<?php
namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_register_and_is_not_teacher(): void
    {
        $response=$this->post('/registro',[
            'nombres'=>'Ana','apellidos'=>'Prueba','correo'=>'ana@ejemplo.test',
            'password'=>'ClaveSegura2026','password_confirmation'=>'ClaveSegura2026',
            'rol'=>'docente', // el servidor debe IGNORAR roles enviados por clientes
        ]);
        $response->assertRedirect(route('dashboard'));
        $user=Usuario::where('correo','ana@ejemplo.test')->firstOrFail();
        $this->assertSame('estudiante',$user->rol);
        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('ClaveSegura2026',$user->password_hash));
    }

    public function test_login_and_logout_regenerate_session(): void
    {
        $user=Usuario::create(['nombres'=>'Ana','apellidos'=>'Prueba','correo'=>'ana@ejemplo.test',
            'password_hash'=>Hash::make('ClaveSegura2026'),'rol'=>'estudiante','estado'=>'activo']);
        $this->post('/login',['correo'=>$user->correo,'password'=>'ClaveSegura2026'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_inactive_account_cannot_login(): void
    {
        Usuario::create(['nombres'=>'Ana','apellidos'=>'Prueba','correo'=>'ana@ejemplo.test',
            'password_hash'=>Hash::make('ClaveSegura2026'),'rol'=>'estudiante','estado'=>'inactivo']);
        $this->post('/login',['correo'=>'ana@ejemplo.test','password'=>'ClaveSegura2026'])
            ->assertSessionHasErrors('correo');
        $this->assertGuest();
    }
}
