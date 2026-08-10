@extends('layouts.tu')

@section('title', 'Tambah Akun Siswa - SMK Kosgoro')

@section('mobile-content')
  <div class="px-5 pt-5">
    @include('pages.tu.siswa._form', ['wrapperClass' => ''])
  </div>
@endsection

@section('desktop-content')
  @include('pages.tu.siswa._form', ['wrapperClass' => 'max-w-3xl'])
@endsection
