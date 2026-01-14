
<div class="layui-inline laydate">
    <label class="layui-form-label">点击时间：</label>
    <div class="layui-input-inline" style="width:100px;">
        <input name="starttime" class="layui-input" id="start_time"/>
    </div>
    <div class="layui-input-inline" style="width: 100px;">
        <input name="endtime" class="layui-input" id="end_time"/>
    </div>
</div>
<div class="layui-inline laydate">
    <label class="layui-form-label">付款时间：</label>
    <div class="layui-input-inline" style="width:100px;">
        <input name="orderstarttime" AUTOCOMPLETE="off" class="layui-input" id="order_start_time"/>
    </div>
    <div class="layui-input-inline" style="width: 100px;">
        <input name="orderendtime" AUTOCOMPLETE="off" class="layui-input" id="order_end_time"/>
    </div>
</div>

<div class="layui-inline">
    <label class="layui-form-label">pid：</label>
    <div class="layui-input-inline">
        <input name="pid" AUTOCOMPLETE="off" class="layui-input" id="pid"/>
    </div>
</div>

<div class="layui-inline">
    <label class="layui-form-label">是否上报：</label>
    <div class="layui-input-inline" style="width:90px;">
        <select name="status" id="status">
            <option value="">全部</option>
            <option value="1">已上报</option>
            <option value="2">未上报</option>
        </select>
    </div>
</div>
<div class="layui-inline">
    <button class="layui-btn layui-btn-primary" id="search"/>搜索</button>
</div>
<div style="text-align: right;"><button type="button" class="layui-btn layui-btn-xs" id="yihuo">上报不显示,疑惑?</button></div>

