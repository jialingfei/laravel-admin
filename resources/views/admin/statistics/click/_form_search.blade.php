
<div class="layui-inline laydate">
    <label class="layui-form-label">点击时间：</label>
    <div class="layui-input-inline" style="width:100px;">
        <input name="starttime" class="layui-input" id="start_time"/>
    </div>
    <div class="layui-input-inline" style="width:100px;">
        <input name="endtime" class="layui-input" id="end_time"/>
    </div>
</div>
<div class="layui-inline">
    <label class="layui-form-label">商品id：</label>
    <div class="layui-input-inline">
        <input name="good_id" class="layui-input" id="good_id"/>
    </div>
</div>
<div class="layui-inline">
    <label class="layui-form-label">pid：</label>
    <div class="layui-input-inline">
        <input name="pid" class="layui-input" id="pid"/>
    </div>
</div>
<div class="layui-inline" >
    <label class="layui-form-label">状态：</label>
    <div class="layui-input-inline" style="width: 90px">
        <select name="status" id="status">
            <option value="">全部</option>
            <option value="1">已匹配</option>
            <option value="2">未匹配</option>
        </select>
    </div>
</div>
<div class="layui-inline">
    <button class="layui-btn layui-btn-primary" id="search"/>搜索</button>
</div>
