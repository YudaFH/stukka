@extends('layouts.admin')

@section('title', 'Edit ' . $document->document_number)
@section('header_title', 'Edit ' . ($document->type === 'invoice' ? 'Invoice' : 'Quotation'))

@section('content')
<div class="space-y-4">
    <a href="{{ route('admin.documents.show', $document->id) }}"
       class="inline-flex items-center gap-2 text-sm font-bold text-slate-600 hover:text-[#001D5E] transition-colors">
        <i data-lucide="arrow-left" class="w-4 h-4"></i>
        <span>Kembali ke Detail Dokumen</span>
    </a>

    @if($errors->any())
        <div class="bg-rose-50 border-2 border-rose-300 text-rose-800 rounded-2xl p-4 text-sm">
            <p class="font-black mb-1">Periksa kembali inputan Anda:</p>
            <ul class="list-disc list-inside space-y-0.5 text-xs">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.documents.update', $document->id) }}" method="POST">
        @csrf
        @method('PUT')
        @include('admin.documents._form')
    </form>
</div>
@endsection
