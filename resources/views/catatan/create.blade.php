@extends('layouts.app')

@section('title', 'Tambah Catatan')

@section('content')
<div class="panel">
    <h2>Tambah Catatan</h2>

    @if($errors->any())
    <div class="alert alert-error">
        <ul>
            @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <form action="/catatan" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="form-group">
            <label>Judul</label>
            <input type="text" name="judul" class="form-control" value="{{ old('judul') }}">
        </div>
        <div class="form-group">
            <label>Isi</label>
            <textarea name="isi" rows="5" class="form-control">{{ old('isi') }}</textarea>
        </div>
        <div class="form-group">
            <label>Lampiran (jpg, png, pdf, txt, maks 2MB)</label>
            <input type="file" name="lampiran" class="form-control">
        </div>
        <button type="submit" class="btn btn-success">Simpan</button>
        <a href="/catatan" class="btn btn-gray">Batal</a>
    </form>
</div>
@endsection