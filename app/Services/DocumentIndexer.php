<?php
namespace App\Services;

use Illuminate\Http\UploadedFile;
use RuntimeException;
use Smalot\PdfParser\Parser;

class DocumentIndexer
{
    public function extract(UploadedFile $file): string
    {
        $ext=mb_strtolower($file->getClientOriginalExtension());
        if ($ext==='pdf') {
            $text=(new Parser)->parseFile($file->getRealPath())->getText();
        } elseif (in_array($ext,['txt','md'],true)) {
            $text=file_get_contents($file->getRealPath());
        } else {
            throw new RuntimeException('Formato no admitido. Usa PDF, TXT o MD.');
        }
        if ($text===false || !mb_check_encoding($text,'UTF-8')) {
            throw new RuntimeException('No se pudo extraer texto UTF-8 del documento.');
        }
        $clean=trim(preg_replace('/\s+/u',' ',$text)??'');
        if (mb_strlen($clean)<50) {
            throw new RuntimeException('El documento no contiene texto suficiente (PDF escaneado: requiere OCR).');
        }
        if (mb_strlen($clean)>100000) {
            throw new RuntimeException('Documento demasiado largo para el procesamiento inicial (máx. 100 000 caracteres de texto).');
        }
        return $clean;
    }

    public function chunks(string $text): array
    {
        $words=preg_split('/\s+/u',$text,-1,PREG_SPLIT_NO_EMPTY)?:[];
        $out=[]; $length=count($words); $size=180; $step=145; $i=0;
        for ($start=0; $start<$length && $i<100; $start+=$step) {
            $part=array_slice($words,$start,$size);
            if (!$part) break;
            $out[]=implode(' ',$part); $i++;
            if ($start+$size >= $length) break;
        }
        return $out;
    }
}
