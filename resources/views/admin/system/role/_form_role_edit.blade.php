{{csrf_field()}}
<div class="layui-form-item">
    <label for="" class="layui-form-label">名称</label>
    <div class="layui-input-inline">
        <input type="text" name="name" value="{{$role->name}}" lay-verify="required" placeholder="请输入名称"
               class="layui-input">
    </div>
</div>

<div class="layui-form-item">
    <label for="" class="layui-form-label">描述</label>
    <div class="layui-input-inline">
        <textarea name="describe" placeholder="请输入描述" class="layui-textarea">{{$role->describe}}</textarea>
    </div>
</div>

<div class="layui-form-item" id="permission">
    <label for="" class="layui-form-label">权限</label>
    <div class="layui-input-block">
        <input type="checkbox" lay-filter="allIn" name="" lay-skin="primary" title="全选" value="">
    </div>
    @foreach($permissions as $permission)
        @if($permission->pid == 0)
            <div class="layui-input-block">
                <input type="checkbox" lay-filter="sonIn" class="permission" name="permissions[]" lay-skin="primary" @if(in_array($permission->id,$rolePermission)) checked  @endif title="{{ $permission->describe }}" value="{{ $permission->id }}">
                <div class="layui-input-block">
                    @foreach($permissions as $v)
                        @if($v->pid == $permission->id)
                            <input id="{{$v->pid}}" type="checkbox" class="permission" name="permissions[]" lay-skin="primary" @if(in_array($v->id,$rolePermission)) checked  @endif  title="{{ $v->describe }}" value="{{ $v->id }}">
                        @endif
                    @endforeach
                </div>
            </div>
        @endif
    @endforeach
</div>

<div class="layui-form-item">
    <div class="layui-input-block">
        <button type="submit" class="layui-btn" lay-submit="" lay-filter="formDemo">确 认</button>
        <a class="layui-btn" href="{{route('admin.system.role')}}">返 回</a>
    </div>
</div>