@extends($docLayout ?? 'docs.layout')

@section('title', 'Tenant Panel User Guide')
@section('doc_heading', 'Tenant Panel — Complete User Guide')
@section('doc_subheading', ($fullCatalog ?? false)
    ? 'Complete reference for every tenant module and feature — products, orders, inventory, accounting, marketing, HR, reports, settings, and integrations.'
    : 'Feature guides for your store: POS, sales, purchases, inventory, accounting, reports, settings, and daily workflows — filtered to what your role can access.')
@section('doc_icon', 'fa-store')
@section('doc_badge', 'Store Operations')

@section('doc_meta')
<div class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white shadow-sm text-sm">
    <i class="fa-solid fa-right-to-bracket text-brand"></i>
    <span class="text-slate-600">Login: <code>/login</code></span>
</div>
@if(collect($sections)->contains(fn ($s) => $s['id'] === 'pos'))
<div class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white shadow-sm text-sm">
    <i class="fa-solid fa-cash-register text-brand"></i>
    <span class="text-slate-600">POS: <code>/pos</code></span>
</div>
@endif
@endsection

@section('sidebar')
@foreach($sections as $section)
<a href="#{{ $section['id'] }}">{{ $section['title'] }}</a>
@endforeach
@endsection

@section('doc_body')
@include('docs.tenant._content')
@endsection
