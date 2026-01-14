{{csrf_field()}}

<div class="layui-form-item">
    <label class="layui-form-label"><span style="color: red;">*</span>父级</label>
    <div class="layui-input-inline">
        <select name="pid" lay-verify="required" lay-search="">
            <option value="0" >顶级</option>
            @foreach($permissions as $k=>$v)
                <option value="{{$v['id']}}" @if($permission->pid == $v['id'])  selected @endif ><?php echo str_repeat('&nbsp;',6*$v['lev']);?>{{$v['name']}}</option>
            @endforeach
        </select>
    </div>
</div>

<div class="layui-form-item">
    <label for="" class="layui-form-label"><span style="color: red;">*</span>权限节点</label>
    <div class="layui-input-block">
        <input type="text" name="name" value="{{$permission->name}}" lay-verify="required" placeholder="请输入" class="layui-input">
    </div>
</div>
<div class="layui-form-item">
    <label for="" class="layui-form-label"><span style="color: red;">*</span>权限描述</label>
    <div class="layui-input-block">
        <input type="text" name="describe" value="{{$permission->describe}}" lay-verify="required" placeholder="请输入" class="layui-input">
    </div>
</div>
<div class="layui-form-item">
    <label for="" class="layui-form-label"><span style="color: red;">*</span>权限路径</label>
    <div class="layui-input-block">
        <input type="text" name="path" value="{{$permission->path}}" lay-verify="required" placeholder="请输入" class="layui-input">
    </div>
</div>

<div class="layui-form-item">
    <div class="layui-input-block">
        <button type="submit" class="layui-btn" lay-submit="" lay-filter="formDemo">确 认</button>
        <a class="layui-btn" href="{{route('admin.system.permission')}}">返 回</a>
    </div>
</div>
