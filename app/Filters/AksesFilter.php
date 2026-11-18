<?php

namespace App\Filters;

use App\Libraries\SesiAkses;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Semua route kecuali beranda dan POST /masuk hanya bisa dibuka setelah kode benar.
 * Dipasang global di app/Config/Filters.php, sehingga route baru otomatis ikut terlindungi.
 * Respons sebelum masuk tidak memuat data apa pun.
 */
class AksesFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (SesiAkses::aktif()) {
            return null;
        }

        if ($request->getMethod() === 'GET' || $request->getMethod() === 'HEAD') {
            return redirect()->to(site_url('/'));
        }

        $response = service('response')->setStatusCode(401);

        $pesan = 'Akses sudah berakhir. Isian belum tersimpan. Gunakan tombol Kembali di browser untuk menyalin isian, lalu masukkan kode lagi di beranda.';

        if (str_contains($request->getHeaderLine('Accept'), 'application/json')) {
            return $response->setJSON(['ok' => false, 'pesan' => $pesan]);
        }

        return $response->setBody(view('akses/berakhir', ['pesan' => $pesan]));
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
