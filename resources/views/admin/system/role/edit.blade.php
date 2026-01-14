@extends('admin.base')

@section('content')
    <div class="layui-card">
        <div class="layui-card-header layuiadmin-card-header-auto">
            <h2>编辑角色</h2>
        </div>
        <div class="layui-card-body">
            <form class="layui-form" action="{{ route('admin.system.role.edit') }}" method="post">
                <input type="hidden" name="id" value="{{$role['id']}}"/>
                {{method_field('put')}}
                @include('admin.system.role._form_role_edit')
            </form>
        </div>
    </div>
@endsection
@section('script')
    @include('admin.system.role._js')
@endsection