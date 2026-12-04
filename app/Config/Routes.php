<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');
$routes->post('masuk', 'Akses::masuk');
$routes->post('keluar', 'Akses::keluar');

$routes->get('kendaraan', 'Kendaraan::index');
$routes->get('kendaraan/perawatan', 'Kendaraan::perawatan');
$routes->get('kendaraan/perawatan/(:segment)', 'Kendaraan::dashboard/$1');
$routes->post('kendaraan/perawatan/(:segment)', 'Kendaraan::simpan/$1');
$routes->get('kendaraan/perawatan/(:segment)/ekspor-pdf', 'Kendaraan::eksporPdf/$1');
$routes->get('kendaraan/perawatan/(:segment)/(:segment)', 'Kendaraan::dashboard/$1/$2');
$routes->post('kendaraan/perawatan/(:segment)/(:segment)', 'Kendaraan::simpan/$1/$2');
// Editor "Terakhir diedit" di sidebar (fetch); tiga segmen sehingga tidak bertabrakan dengan slug halaman.
$routes->post('kendaraan/perawatan/(:segment)/metadata/terakhir-diedit', 'Kendaraan::simpanDiedit/$1');
// Dashboard Catatan: GET baca/edit (?mode=konten|sidebar), POST simpan isi atau susunan menu.
$routes->get('kendaraan/catatan', 'Catatan::index');
$routes->post('kendaraan/catatan', 'Catatan::simpanMenu');
$routes->get('kendaraan/catatan/ekspor-pdf', 'Catatan::eksporPdf');
$routes->get('kendaraan/catatan/(:segment)', 'Catatan::halaman/$1');
$routes->post('kendaraan/catatan/(:segment)', 'Catatan::simpanIsi/$1');
