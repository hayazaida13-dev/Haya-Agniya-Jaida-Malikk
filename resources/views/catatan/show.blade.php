@extends('layouts.app')

@section('title', $catatan->judul)

@section('content')
@php
    $ext = $catatan->lampiran ? strtolower(pathinfo($catatan->lampiran, PATHINFO_EXTENSION)) : null;
    $urlLampiran = $catatan->lampiran ? asset('storage/lampiran/' . $catatan->lampiran) : null;
@endphp
<div class="card">
    <div class="card-header">
        <h4 class="mb-1">{{ $catatan->judul }}</h4>
        <p class="text-muted mb-0">Dibuat pada: {{ $catatan->created_at->locale('id')->translatedFormat('d F Y \p\u\k\u\l H.i') }}</p>
        <small class="text-success">{{ $catatan->user->name }}</small>
        @if($catatan->lampiran)
            <span class="badge bg-info ms-2">Ada lampiran</span>
        @endif
        @if($catatan->is_archived)
            <span class="badge bg-secondary ms-2">Diarsipkan</span>
        @endif
    </div>
    <div class="card-body">
        <p style="white-space: pre-line;">{{ $catatan->isi }}</p>

        @if($catatan->lampiran)
            <hr>
            <h6>Lampiran</h6>
            @if(in_array($ext, ['jpg', 'jpeg', 'png']))
                <img src="{{ $urlLampiran }}" alt="Lampiran" class="img-fluid rounded" style="max-height: 400px;">
            @else
                <a href="{{ $urlLampiran }}" target="_blank" class="btn btn-outline-primary btn-sm">
                    <i class="fas fa-paperclip"></i> {{ $catatan->lampiran }}
                </a>
            @endif
        @endif
    </div>
    <div class="card-footer text-end">
        <a href="/catatan" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>

        @if($catatan->is_archived)
            <form action="/catatan/{{ $catatan->id }}/unarchive" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-undo"></i> Pulihkan
                </button>
            </form>
        @else
            <form action="/catatan/{{ $catatan->id }}/archive" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-outline-secondary"
                        onclick="return confirm('Arsipkan catatan ini?')">
                    <i class="fas fa-archive"></i> Arsipkan
                </button>
            </form>
        @endif

        <a href="/catatan/{{ $catatan->id }}/edit" class="btn btn-warning">
            <i class="fas fa-edit"></i> Edit
        </a>

        <button type="button" class="btn btn-danger"
                onclick="bukaModalHapus('/catatan/{{ $catatan->id }}', '{{ addslashes($catatan->judul) }}')">
            <i class="fas fa-trash"></i> Hapus
        </button>
    </div>
</div>
@endsection
