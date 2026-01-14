<link rel="stylesheet" href="{{asset('tool/kindeditor/themes/default/default.css')}}" />
<script charset="utf-8" src="{{asset('tool/kindeditor/kindeditor-all.js')}}"></script>
<script charset="utf-8" src="{{asset('tool/kindeditor/lang/zh-CN.js')}}"></script>
<script src="{{asset('js/kindeditor.js')}}" type="text/javascript"></script>
<script>
    Kind_upload_json = "{{route('kindeditor.upload_json')}}";
    Kind_file_manager_json = "{{route('kindeditor.file_manager_json')}}";
</script>