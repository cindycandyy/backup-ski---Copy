<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Http\UploadedFile;

/**
 * Cek MIME asli file (dari isi/magic-byte, via fileinfo -- ekstensi PHP bawaan, tanpa
 * dependency baru) cocok dgn daftar tipe yg diizinkan -- mitigasi murah utk file
 * berbahaya yg cuma di-rename ekstensinya (mis. .exe jadi .pdf). BUKAN pengganti
 * antivirus/malware scan sungguhan (yg butuh infra terpisah), cuma penyaring dasar.
 */
trait ValidatesFileSignature
{
    /**
     * @param  list<string>  $mimeDiizinkan  daftar MIME asli yg valid, mis. ['application/pdf', 'image/jpeg']
     */
    protected function tolakJikaSignatureTidakCocok(UploadedFile $file, array $mimeDiizinkan): ?string
    {
        $mimeAsli = finfo_file(finfo_open(FILEINFO_MIME_TYPE), $file->getRealPath());

        if (! in_array($mimeAsli, $mimeDiizinkan, true)) {
            return 'File "'.$file->getClientOriginalName().'" tidak sesuai format yang diizinkan (terdeteksi sbg '.$mimeAsli.').';
        }

        return null;
    }
}
