@extends('admin.base')

@section('content')
    <div class="layui-card">
        <div class="layui-card-header layuiadmin-card-header-auto">
            <h2>创建分类</h2>
        </div>
        <div class="layui-card-body">
            <form class="layui-form" action="{{ route('admin.system.permission.create') }}" method="post">
                @include('admin.system.permission._form_create')
            </form>
        </div>
    </div>
@endsection
