<?php
namespace Tests\Feature;

use App\Models\Curso;
use App\Models\Material;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthorizationAndCrudTest extends TestCase
{
    use RefreshDatabase;
    private function user(string $rol,string $mail): Usuario
    {
        return Usuario::create(['nombres'=>'Test','apellidos'=>'Usuario','correo'=>$mail,
            'password_hash'=>Hash::make('ClaveSegura2026'),'rol'=>$rol,'estado'=>'activo']);
    }
    public function test_only_teacher_can_create_courses_and_owner_can_update_delete(): void
    {
        $teacher=$this->user('docente','docente@test.edu');
        $student=$this->user('estudiante','est@test.edu');
        $this->actingAs($student)->post(route('cursos.store'),[
            'codigo'=>'ADI01','nombre'=>'Distribuidas','estado'=>'activo',])->assertForbidden();
        $this->actingAs($teacher)->post(route('cursos.store'),[
            'codigo'=>'ADI01','nombre'=>'Distribuidas','estado'=>'activo',])->assertRedirect();
        $curso=Curso::where('codigo','ADI01')->firstOrFail();
        $this->assertSame($teacher->id,$curso->docente_id);
        $this->actingAs($teacher)->put(route('cursos.update',$curso),[
            'codigo'=>'ADI02','nombre'=>'Distribuidas II','estado'=>'activo',])->assertRedirect();
        $this->assertDatabaseHas('cursos',['codigo'=>'ADI02']);
        $this->actingAs($teacher)->delete(route('cursos.destroy',$curso))->assertRedirect();
        $this->assertDatabaseMissing('cursos',['id'=>$curso->id]);
    }
    public function test_teacher_cannot_edit_course_belonging_to_another_teacher(): void
    {
        $one=$this->user('docente','one@test.edu'); $two=$this->user('docente','two@test.edu');
        $course=Curso::create(['docente_id'=>$one->id,'codigo'=>'G001','nombre'=>'Curso privado','estado'=>'activo']);
        $this->actingAs($two)->get(route('cursos.edit',$course))->assertForbidden();
        $this->actingAs($two)->delete(route('cursos.destroy',$course))->assertForbidden();
    }
    public function test_student_requires_enrollment_to_access_course_and_material(): void
    {
        $teacher=$this->user('docente','teacher@test.edu'); $student=$this->user('estudiante','student@test.edu');
        $course=Curso::create(['docente_id'=>$teacher->id,'codigo'=>'G001','nombre'=>'Curso privado','estado'=>'activo']);
        $material=Material::create(['curso_id'=>$course->id,'registrado_por'=>$teacher->id,
            'titulo'=>'Guía real','tipo'=>'guia','estado'=>'publicado']);
        $this->actingAs($student)->get(route('cursos.show',$course))->assertForbidden();
        $this->actingAs($student)->get(route('materiales.show',$material))->assertForbidden();
        $this->actingAs($teacher)->post(route('cursos.enroll',$course),['correo'=>$student->correo])->assertRedirect();
        $this->actingAs($student)->get(route('cursos.show',$course))->assertOk();
        $this->actingAs($student)->get(route('materiales.show',$material))->assertOk();
    }
}
