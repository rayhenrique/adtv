@extends('layouts.admin')

@section('title', 'Nova Publicação')
@section('page_title', 'Nova Publicação')

@section('content')
<form method="POST" action="{{ route('admin.posts.store') }}" enctype="multipart/form-data">
    @csrf
    @include('admin.posts._form')
</form>
@endsection
