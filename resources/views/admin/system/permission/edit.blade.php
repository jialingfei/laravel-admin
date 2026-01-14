@extends('admin.base')

@section('content')
    <div class="layui-card">
        <div class="layui-card-header layuiadmin-card-header-auto">
            <h2>编辑分类</h2>
        </div>
        <div class="layui-card-body">
            <form class="layui-form" action="{{ route('admin.system.permission.edit') }}" method="post">
                <input type="hidden" name="id" value="{{$permission->id}}"/>
                {{method_field('put')}}
                @include('admin.system.permission._form_edit')
            </form>
        </div>
    </div>
@endsection
