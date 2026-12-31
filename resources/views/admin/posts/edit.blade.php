@extends('layouts.admin')

@section('title', 'Editar Publicação')
@section('page_title', 'Editar Publicação')

@section('content')
<form method="POST" action="{{ route('admin.posts.update', $post) }}" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    @include('admin.posts._form')
</form>
@endsection
