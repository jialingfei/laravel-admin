@extends('admin.base')

@section('content')
    <div class="layui-card">
        <div class="layui-card-header layuiadmin-card-header-auto">
            <h2>编辑管理员</h2>
        </div>
        <div class="layui-card-body">
            <form class="layui-form" action="{{ route('admin.system.user.edit') }}" method="post">
                <input type="hidden" name="id" value="{{$admin['id']}}"/>
                {{method_field('put')}}
                @include('admin.system.user._form_user_edit')
            </form>
        </div>
    </div>
@endsection