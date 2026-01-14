<div class="layui-inline">
    <label class="layui-form-label">名称：</label>
    <div class="layui-input-inline">
        <input name="name" class="layui-input" id="name"/>
    </div>
</div>
{{--<div class="layui-inline">--}}
    {{--<label class="layui-form-label">状态：</label>--}}
    {{--<div class="layui-input-inline">--}}
        {{--<select name="status" id="status">--}}
            {{--<option value="0">全部</option>--}}
        {{--</select>--}}
    {{--</div>--}}
{{--</div>--}}
<div class="layui-inline">
    <button class="layui-btn layui-btn-primary" id="search"/>搜索</button>
    <button class="layui-btn layui-btn-primary" id="refresh"/>刷新</button>
    <a class="layui-btn layui-btn-primary" href="{{ route('admin.system.role.createForm') }}">添 加</a>
</div>
