@extends('admin.base')

@section('content')
    <div class="layui-card">
        <div class="layui-card-header layuiadmin-card-header-auto">
            <h2>创建管理员</h2>
        </div>
        <div class="layui-card-body">
            <form class="layui-form" action="{{ route('admin.system.user.create') }}" method="post">
                @include('admin.system.user._form_user_create')
            </form>
        </div>
    </div>
@endsection