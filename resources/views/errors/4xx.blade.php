@extends('errors.layout')
@section('kode', $exception->getStatusCode())
@section('judul', 'Permintaan tidak dapat diproses')
@section('pesan', 'Ada yang kurang tepat pada permintaan Anda. Periksa kembali, lalu coba lagi.')
