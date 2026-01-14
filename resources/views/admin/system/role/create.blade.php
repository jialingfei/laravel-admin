@extends('admin.base')

@section('content')
    <div class="layui-card">
        <div class="layui-card-header layuiadmin-card-header-auto">
            <h2>创建角色</h2>
        </div>
        <div class="layui-card-body">
            <form class="layui-form" action="{{ route('admin.system.role.create') }}" method="post">
                @include('admin.system.role._form_role_create')
            </form>
        </div>
    </div>
@endsection
@section('script')
    @include('admin.system.role._js')
@endsection