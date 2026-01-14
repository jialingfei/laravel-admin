<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuthIdsModel;
use App\Models\Export;
use App\Models\JdPageLinkModel;
use App\Models\JdTokenModel;
use App\Models\JdUcClickIdsModel;
use App\Models\JdWbClickIdsModel;
use App\Models\KsAppsModel;
use App\Models\PageImgModel;
use App\Models\PageLinkModel;
use App\Models\PddPageLinkModel;
use App\Models\PddTokenModel;
use App\Models\UcAppsModel;
use App\Models\WbAppsModel;
use App\Models\WbInfoModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Maatwebsite\Excel\Facades\Excel;

/**
 * 用户管理落地页
 * @package App\Http\Controllers\Admin
 */
class ResourceController extends Controller
{
    public function __construct(Request $request)
    {
        $this->rolesArr = config('param.roles');
        $url = parse_url($request->url());
        $scheme = $url['scheme'];
        $host = $url['host'];
        $this->tbopen =  $scheme . '://' . $host ."/api/weibo/undertake?page=";#淘宝跳转页
        $this->jdopen =  $scheme . '://' . $host ."/api/jdUndertake?page=";#京东跳转页
        $this->pddopen =  $scheme . '://' . $host ."/api/pddUndertake?page=";#拼多多跳转页
    }
//=====================微博-淘宝 落地页列表=============
    //落地页
    public function index(){
        $userData = \Auth::user();
        $roles_id = $userData['Roles'][0]['id'];
        $userid = $userData['id'];
        //查询当前用户管理的微博账号
        $wbList = WbAppsModel::query()
            ->when(!in_array($roles_id,$this->rolesArr),function($query) use ($userid){
                return $query->where("userid",$userid);
            })->get()->toarray();
        $is_role = 0;
        if (in_array($roles_id,$this->rolesArr)){
            $is_role = 1;
        }
        return view("admin.resource.landpage.index")->with("wbList",$wbList)->with('is_role',$is_role);
    }
    //落地页列表
    public function indexList(Request $request){
        $userData = \Auth::user();
        $roles_id = $userData['Roles'][0]['id'];
        $userid = $userData['id'];

        $data = $request->all(['pid','key','name','good_id','wb_app_id']);
        $model = PageLinkModel::from("page_link as a")->leftjoin("admin as b","a.userid","=","b.id")->orderby("a.id","desc")->where("a.platform",1);
        $result = $model->when($data['pid'],function($query) use ($data){
                    return $query->where("a.pid",$data['pid']);
                })
                ->when($data['key'],function($query) use ($data){
                    return $query->where("a.key",$data['key']);
                })
                ->when($data['name'],function ($query) use ($data){
                    return $query->where("a.name","like","%".$data['name']."%");
                })
                ->when($data['good_id'],function ($query) use ($data){
                    return $query->where("a.good_id",$data['good_id']);
                })
                ->when($data['wb_app_id'],function($query) use ($data){
                    return $query->where('a.wb_app_id',$data['wb_app_id']);
                })
                ->when(!in_array($roles_id,$this->rolesArr),function($query) use ($userid){
                    return $query->where("a.userid",$userid);
                })
                ->select("a.*","b.name as create_name")->paginate($request->get('limit', self::ADMIN_PAGE_NUM))->toArray();
        foreach($result['data'] as $key => &$value){
            $value['transfer_url'] = $this->tbopen . $value['key'];
        }
        $res = [
            'code'  => 0,
            'msg'   => '',
            'count' => $result['total'],
            'data'  => $result['data']
        ];
        return response()->json($res);
    }
    //添加页面
    public function createForm(){
        $userData = \Auth::user();
        $roles_id = $userData['Roles'][0]['id'];
        $userid = $userData['id'];
        if (!in_array($roles_id,$this->rolesArr)){
            $wbList = WbAppsModel::where('userid',$userid)->get()->toarray();
        }else{
            $wbList = WbAppsModel::get()->toarray();
        }
        return view("admin.resource.landpage.createForm")->with("wbList",$wbList);
    }
    //添加
    public function create(Request $request){
        $data = $request->all(['name','img_id','pid','wb_app_name','link','skip','skip_time']);
        if (!$data['name'] || !$data['pid'] || !$data['wb_app_name'] || !$data['link']){
            return back()->withErrors('参数不全!');
        }
        if ($data['skip'] && !$data['skip_time']){
            return back()->withErrors('选择自动跳转，时间必填，不能为零!');
        }

        $userData = \Auth::user();
        $userid = $userData['id'];
        //查询微博账户
        $wb_app_info = WbAppsModel::where("app_account",$data['wb_app_name'])->where("userid",$userid)->first();
        if(!$wb_app_info){
            #return back()->withErrors('该账户还未添加，前往微博应用进行添加!');
        }
        if ($wb_app_info['is_open'] == 0){
            return back()->withErrors('该账户还未联调，前往微博应用进行联调!');
        }
        //判断是否有落地页
        if ($data['img_id']){
            //查询图片id
            $img = PageImgModel::where("id",$data['img_id'])->where("userid",$userid)->first();
            if (!$img){
                return back()->withErrors('落地页图片不属于本账号或素材id不对，请添加素材落地页!');
            }
            if ($img['status'] == 2){
                return back()->withErrors('该落地页图片已隐藏，如使用请修改落地页素材状态!');
            }
        }

        //判断监测链接是否正确
        if(!strstr($data['link'],"s.click.")){
            return back()->withErrors('监测链接不正确，必须为https://s.click.taobao.com开头!');
        }
        $key = $this->make_password();

        $wb_app_id = $wb_app_info['id'];
        $in_data['key'] = $key;
        $in_data['name'] = $data['name'];
        $in_data['img_id'] = $data['img_id']??0;
        $in_data['img'] = $img['img']??'';
        $in_data['pid'] = trim($data['pid']);
        $in_data['good_id'] = 0;#$data['good_id'];
        $in_data['wb_app_id'] = $wb_app_id;
        $in_data['wb_app_name'] = $data['wb_app_name'];
        $in_data['link'] = trim($data['link']);
        $in_data['skip'] = $data['skip']??0;
        $in_data['skip_time'] =  $data['skip'] == 0 ? 0 : $data['skip_time'];
        $in_data['userid'] = $userid;
        $in_data['platform'] = 1;

        PageLinkModel::create($in_data);
        //添加redis缓存
        $redis_key = "zswx_page_link:".$key;
        Redis::set($redis_key,json_encode($in_data));

        return redirect()->to(route('admin.resource.index'))->with(['status' => '转链成功']);


    }
    //编辑落地页页面
    public function editForm(Request $request){
        $id = $request->id;
        if (!$id){
            return back()->withErrors('缺少参数');
        }
        $data = PageLinkModel::where("id",$id)->first();

        $userData = \Auth::user();
        $roles_id = $userData['Roles'][0]['id'];

        $is_role = 0;
        if (in_array($roles_id,$this->rolesArr)){
            $is_role = 1;
        }
        return view("admin.resource.landpage.edit")->with('info',$data)->with("is_role",$is_role);
    }
    //编辑落地页
    public function edit(Request $request){
        $data = $request->all();
        if (!$data['id']){
            return back()->withErrors('缺少参数');
        }
        if ($data['skip'] && !$data['skip_time']){
            return back()->withErrors('选择自动跳转，时间必填，不能为零!');
        }

        $userData = \Auth::user();
        $userid = $userData['id'];
        $roles_id = $userData['Roles'][0]['id'];
        $is_role = 0;
        if (in_array($roles_id,$this->rolesArr)){
            $is_role = 1;
        }

        //判断落地页
        if ($data['img_id']){
            $img = PageImgModel::where("id",$data['img_id'])->where("userid",$userid)->first();
            if (!$img && $is_role == 0){
                return back()->withErrors('落地页图片不属于本账号或素材id不对，请添加素材落地页!');
            }
            if ($img['status'] == 2){
                return back()->withErrors('该落地页图片已隐藏，如使用请修改落地页素材状态!');
            }
        }
        $update_data['img'] = $img['img']??'';
        $update_data['img_id'] = $data['img_id']??0;
        $update_data['skip'] = $data['skip']??0;
        $update_data['skip_time'] = $data['skip'] == 0 ? 0 : $data['skip_time'];
        #监测链接
        if (isset($data['link'])){
            $update_data['link'] = $data['link'];
        }
        #pid
        if (isset($data['pid'])){
            $update_data['pid'] = $data['pid'];
        }

        PageLinkModel::where("id",$data['id'])->update($update_data);

        $info = PageLinkModel::where("id",$data['id'])->first();
        $redis_key = "zswx_page_link:".$info['key'];
        Redis::set($redis_key,json_encode($info));
        return redirect()->to(route('admin.resource.index'))->with(['status' => '编辑落地页成功']);
    }
    //导出
    public function downLandpage(Request $request){
        ini_set('memory_limit', -1);

        $data = $request->all();
        $authData = \Auth::user();
        $userid = $authData['id'];
        $roles_id = $authData['roles'][0]['id'];

        $model = PageLinkModel::leftJoin("page_img",'page_img.id','=','page_link.img_id')->orderby("page_link.id","desc")->where('page_link.platform',1);
        $result = $model->when($data['pid'],function($query) use ($data){
                        return $query->where("page_link.pid",$data['pid']);
                    })
                    ->when($data['key'],function($query) use ($data){
                        return $query->where("page_link.key",$data['key']);
                    })
                    ->when($data['name'],function ($query) use ($data){
                        return $query->where("page_link.name","like","%".$data['name']."%");
                    })
                    ->when($data['good_id'],function ($query) use ($data){
                        return $query->where("page_link.good_id",$data['good_id']);
                    })
                    ->when($data['wb_app_id'],function($query) use ($data){
                        return $query->where('page_link.wb_app_id',$data['wb_app_id']);
                    })
                    ->when(!in_array($roles_id,$this->rolesArr),function($query) use ($userid){
                        return $query->where("page_link.userid",$userid);
                    })->select("page_link.key","page_link.name","page_link.img","page_img.name as i_name","page_link.pid","page_link.good_id","page_link.wb_app_name","page_link.link")
                    ->get()->each(function($query) {
                        $query->transfer_url = $this->tbopen.$query->key;
                        $query->good_id = $query->good_id." ";
                        return $query;
                    })->toarray();
        if (!$result) {
            return redirect()->to(route('admin.resource.index'))->with(['status' => '没有数据']);
        }
        $fileName = "落地页配置-". date("Y_m_d_H_i_s") .".xls";
        $row = [['key'=>'key值','name'=>'名称','img'=>'图片素材','i_name'=>'图片名称','pid'=>'pid','good_id'=>'商品id','wb_app_name'=>'所属微博','link'=>'监测链接','transfer_url'=>'落地页链接(用于投放)']];
        #Excel::store(new Export($row,$result),$fileName );
        return Excel::download(new Export($row,$result), $fileName);
    }
    //刷新落地页缓存
    public function setLandCache(Request $request){
        $id = $request->get('id');
        $info = PageLinkModel::where("id",$id)->first();
        //添加redis缓存
        $redis_key = "zswx_page_link:".$info->key;
        Redis::set($redis_key,json_encode($info));
        $res = [
            'code'  => 0,
            'msg'   => '更新缓存成功',
        ];
        return response()->json($res);
    }

    /**
     * 批量上传落地页配置
     */
    public function batchWbToTbLandPageCreate(Request $request){
        $file = $request->file('excel_file');
        $path = $file->getRealPath();
        $extension = $file->getClientOriginalName();
        $excel = '';
        if (pathinfo($extension,PATHINFO_EXTENSION) === 'xlsx'){
            $excel = 'Xlsx';
        }
        if ($excel != 'Xlsx'){
            return redirect()->to(route('admin.resource.index'))->with(['status' => '上传文件格式不正确']);
        }
        // 读取Excel文件中的数据
        $data = Excel::toArray([], $path,null,$excel);
        #print_r($data);die;
        if (!isset($data[0]) || !$data[0]){
            return redirect()->to(route('admin.resource.index'))->with(['status' => 'excel数据有误']);
        }

        $userData = \Auth::user();
        $userid = $userData['id'];


        $newData = [];

        foreach($data[0] as $key => $value){
            if ($key == 0 || !$value[0]) continue;
            $newData[] = [
                'name' => $value[0]??'',
                'img_id' => $value[1]??0,
                'pid' => $value[2]??'',
                'wb_u_id' => $value[3]??'',
                'link' => $value[4]??'',
            ];
        }
        #处理数据
        if ($newData){
            foreach($newData as $k => $v){
                if (!$v['pid']) return redirect()->to(route('admin.resource.index'))->with(['status' => 'pid必填!名称为:'.$v['name']]);
                if (!$v['wb_u_id']) return redirect()->to(route('admin.resource.index'))->with(['status' => '粉丝通UID必填!名称为:'.$v['name']]);
                if (!$v['link']) return redirect()->to(route('admin.resource.index'))->with(['status' => '监测链接必填!名称为:'.$v['name']]);

                #判断图片id
                if ($v['img_id']){
                    //查询图片id
                    $img = PageImgModel::where("id",$v['img_id'])->where("userid",$userid)->first();
                    if (!$img){
                        return redirect()->to(route('admin.resource.index'))->with(['status' => '落地页图片不属于本账号或素材id不对,素材ID:'.$v['img_id']]);
                    }
                    if ($img['status'] == 2){
                        return redirect()->to(route('admin.resource.index'))->with(['status' => '该落地页图片已隐藏，如使用请修改落地页素材状态!素材ID:'.$v['img_id']]);
                    }
                }
                #判断粉丝通uid是否联调
                $wb_app_info = WbAppsModel::where("app_number",$v['wb_u_id'])->where("userid",$userid)->first();
                if(!$wb_app_info){
                    return redirect()->to(route('admin.resource.index'))->with(['status' => '该账户还未添加，前往微博应用进行添加!粉丝通UID:'.$v['wb_u_id']]);
                }
                if ($wb_app_info['is_open'] == 0){
                    return redirect()->to(route('admin.resource.index'))->with(['status' => '该账户还未联调，前往微博应用进行联调!粉丝通UID:'.$v['wb_u_id']]);
                }
                #判断监测链接
                if(!strstr($v['link'],"s.click.")){
                    return redirect()->to(route('admin.resource.index'))->with(['status' => '监测链接不正确，必须为https://s.click.taobao.com开头!名称为:'.$v['name']]);
                }
            }
            foreach($newData as $k => $v){
                $key = $this->make_password();

                $imgInfo = [];
                if ($v['img_id']){
                    $imgInfo = PageImgModel::where("id",$v['img_id'])->first();
                }
                $wbInfo = WbAppsModel::where("app_number",$v['wb_u_id'])->first();
                $in_data['key'] = $key;
                $in_data['name'] = $v['name'];
                $in_data['img_id'] = $imgInfo['id']??0;
                $in_data['img'] = $imgInfo['img']??'';
                $in_data['pid'] = trim($v['pid']);
                $in_data['good_id'] = 0;
                $in_data['wb_app_id'] = $wbInfo['id'];
                $in_data['wb_app_name'] = $wbInfo['account_name'];
                $in_data['link'] = trim($v['link']);
                $in_data['skip'] = 0;
                $in_data['skip_time'] =  0;
                $in_data['userid'] = $userid;
                $in_data['platform'] = 1;

                PageLinkModel::create($in_data);
                //添加redis缓存
                $redis_key = "zswx_page_link:".$key;
                Redis::set($redis_key,json_encode($in_data));
            }
            return redirect()->to(route('admin.resource.index'))->with(['status' => '添加成功:'.count($newData).'条']);
        }

    }

//=====================微博-京东 落地页列表=============

    //微博-京东落地页
    public function wbToJdIndex(){
        $userData = \Auth::user();
        $roles_id = $userData['Roles'][0]['id'];
        $userid = $userData['id'];
        //查询当前用户管理的微博账号
        $wbList = WbAppsModel::query()
            ->when(!in_array($roles_id,$this->rolesArr),function($query) use ($userid){
                return $query->where("userid",$userid);
            })->get()->toarray();
        $is_role = 0;
        if (in_array($roles_id,$this->rolesArr)){
            $is_role = 1;
        }
        return view("admin.resource.landpage.wbToJdIndex")->with("wbList",$wbList)->with('is_role',$is_role);
    }
    public function wbToJdIndexList(Request $request){
        $userData = \Auth::user();
        $roles_id = $userData['Roles'][0]['id'];
        $userid = $userData['id'];

        $data = $request->all(['key','union_id','name','good_id','wb_app_id']);
        $model = JdPageLinkModel::from("jd_page_link as a")->leftjoin("admin as b","a.userid","=","b.id")->orderby("a.id","desc")->where("a.platform",1);
        $result = $model->when($data['key'],function($query) use ($data){
                return $query->where("a.key",$data['key']);
            })
            ->when($data['name'],function ($query) use ($data){
                return $query->where("a.name","like","%".$data['name']."%");
            })
            ->when($data['union_id'],function ($query) use ($data){
                return $query->where("a.union_id",$data['union_id']);
            })
            ->when($data['good_id'],function ($query) use ($data){
                return $query->where("a.good_id",$data['good_id']);
            })
            ->when($data['wb_app_id'],function($query) use ($data){
                return $query->where('a.wb_app_id',$data['wb_app_id']);
            })
            ->when(!in_array($roles_id,$this->rolesArr),function($query) use ($userid){
                return $query->where("a.userid",$userid);
            })
            ->select("a.*","b.name as create_name")->paginate($request->get('limit', self::ADMIN_PAGE_NUM))->toArray();
        foreach($result['data'] as $key => &$value){
            $value['transfer_url'] = $this->jdopen . $value['key'];
        }
        $res = [
            'code'  => 0,
            'msg'   => '',
            'count' => $result['total'],
            'data'  => $result['data']
        ];
        return response()->json($res);
    }
    //微博-京东添加
    public function wbToJdCreateForm(){
        $userData = \Auth::user();
        $roles_id = $userData['Roles'][0]['id'];
        $userid = $userData['id'];
        if (!in_array($roles_id,$this->rolesArr)){
            $wbList = WbAppsModel::where('userid',$userid)->get()->toarray();
            $jdList = JdTokenModel::where("user_id",$userid)->get()->toarray();
        }else{
            $wbList = WbAppsModel::get()->toarray();
            $jdList = JdTokenModel::get()->toarray();
        }
        return view("admin.resource.landpage.wbToJdCreateForm")->with("wbList",$wbList)->with("jdList",$jdList);
    }
    public function wbToJdCreate(Request $request){
        $data = $request->all(['name','img_id','union_id','good_id','wb_app_name','skip','skip_time']);
        if (!$data['name'] || !$data['union_id'] || !$data['wb_app_name'] || !$data['good_id']){
            return back()->withErrors('参数不全!');
        }
        if ($data['skip'] && !$data['skip_time']){
            return back()->withErrors('选择自动跳转，时间必填，不能为零!');
        }

        $userData = \Auth::user();
        $userid = $userData['id'];
        //查询微博账户
        $wb_app_info = WbAppsModel::where("app_account",$data['wb_app_name'])->where("userid",$userid)->first();
        if(!$wb_app_info){
            return back()->withErrors('该账户还未添加，前往微博应用进行添加!');
        }
        if ($wb_app_info['is_open'] == 0){
            return back()->withErrors('该账户还未联调，前往微博应用进行联调!');
        }
        //判断是否有落地页
        if ($data['img_id']){
            //查询图片id
            $img = PageImgModel::where("id",$data['img_id'])->where("userid",$userid)->first();
            if (!$img){
                return back()->withErrors('落地页图片不属于本账号或素材id不对，请添加素材落地页!');
            }
            if ($img['status'] == 2){
                return back()->withErrors('该落地页图片已隐藏，如使用请修改落地页素材状态!');
            }
        }

        $key = $this->make_password();


        $url = "http://api.tbk.dingdanxia.com/jd/by_unionid_promotion";
        $param['apikey'] = config("param.taobao.apikey");
        $param['materialId'] = $data['good_id'];
        $param['unionId'] = $data['union_id'];
        $param['positionId'] = time() . rand(10000,99999);

        $request_1 = Http::post($url,$param);
        if ($request_1->getStatusCode() != 200){
            #转链请求失败
            echo '[订单侠-京东获取转链失败-1]';die;
        }

        $requestRes = json_decode($request_1->getBody()->getContents(),true);
        if ($requestRes['code'] == 200 && isset($requestRes['data']['shortURL'])){
            $short_url = $requestRes['data']['shortURL'];
        }


        $wb_app_id = $wb_app_info['id'];
        $in_data['key'] = $key;
        $in_data['name'] = $data['name'];
        $in_data['img_id'] = $data['img_id']??0;
        $in_data['img'] = $img['img']??'';
        $in_data['good_id'] = $data['good_id'];
        $in_data['pid'] = $param['positionId'];
        $in_data['short_url'] = $short_url??'';
        $in_data['wb_app_id'] = $wb_app_id;
        $in_data['wb_app_name'] = $data['wb_app_name'];
        $in_data['union_id'] = $data['union_id'];
        $in_data['skip'] = $data['skip']??0;
        $in_data['skip_time'] =  $data['skip'] == 0 ? 0 : $data['skip_time'];
        $in_data['userid'] = $userid;
        $in_data['platform'] = 1;

        JdPageLinkModel::create($in_data);
        //添加redis缓存
        $redis_key = "zswx_jd_page_link:".$key;
        Redis::set($redis_key,json_encode($in_data));

        return redirect()->to(route('admin.resource.wbToJdIndex'))->with(['status' => '转链成功']);

    }

    //编辑
    public function wbToJdEditForm(Request $request){
        $id = $request->id;
        if (!$id){
            return back()->withErrors('缺少参数');
        }
        $data = JdPageLinkModel::where("id",$id)->first();

        $userData = \Auth::user();
        $roles_id = $userData['Roles'][0]['id'];

        $is_role = 0;
        if (in_array($roles_id,$this->rolesArr)){
            $is_role = 1;
        }
        return view("admin.resource.landpage.wbToJdEdit")->with('info',$data)->with("is_role",$is_role);
    }
    public function wbToJdEdit(Request $request){
        $data = $request->all();
        if (!$data['id']){
            return back()->withErrors('缺少参数');
        }
        if ($data['skip'] && !$data['skip_time']){
            return back()->withErrors('选择自动跳转，时间必填，不能为零!');
        }

        $userData = \Auth::user();
        $userid = $userData['id'];
        $roles_id = $userData['Roles'][0]['id'];
        $is_role = 0;
        if (in_array($roles_id,$this->rolesArr)){
            $is_role = 1;
        }

        //判断落地页
        if ($data['img_id']){
            $img = PageImgModel::where("id",$data['img_id'])->where("userid",$userid)->first();
            if (!$img && $is_role == 0){
                return back()->withErrors('落地页图片不属于本账号或素材id不对，请添加素材落地页!');
            }
            if ($img['status'] == 2){
                return back()->withErrors('该落地页图片已隐藏，如使用请修改落地页素材状态!');
            }
        }
        $update_data['img'] = $img['img']??'';
        $update_data['img_id'] = $data['img_id']??0;
        $update_data['skip'] = $data['skip']??0;
        $update_data['skip_time'] = $data['skip'] == 0 ? 0 : $data['skip_time'];

        JdPageLinkModel::where("id",$data['id'])->update($update_data);

        $info = JdPageLinkModel::where("id",$data['id'])->first();
        $redis_key = "zswx_jd_page_link:".$info['key'];
        Redis::set($redis_key,json_encode($info));
        return redirect()->to(route('admin.resource.wbToJdIndex'))->with(['status' => '编辑落地页成功']);
    }

    //更新缓存
    public function setWbToJdLandCache(Request $request){
        $id = $request->get('id');
        $info = JdPageLinkModel::where("id",$id)->first();
        //添加redis缓存
        $redis_key = "zswx_jd_page_link:".$info->key;
        Redis::set($redis_key,json_encode($info));
        $res = [
            'code'  => 0,
            'msg'   => '更新缓存成功',
        ];
        return response()->json($res);
    }

    //导出落地页
    public function downWbToJdLandpage(Request $request){
        $data = $request->all();
        $authData = \Auth::user();
        $userid = $authData['id'];
        $roles_id = $authData['roles'][0]['id'];

        $model = JdPageLinkModel::leftJoin("page_img",'page_img.id','=','jd_page_link.img_id')->orderby("jd_page_link.id","desc")->where('jd_page_link.platform',1);
        $result = $model->when($data['key'],function($query) use ($data){
                return $query->where("page_link.key",$data['key']);
            })
            ->when($data['name'],function ($query) use ($data){
                return $query->where("page_link.name","like","%".$data['name']."%");
            })
            ->when($data['union_id'],function ($query) use ($data){
                return $query->where("a.union_id",$data['union_id']);
            })
            ->when($data['good_id'],function ($query) use ($data){
                return $query->where("page_link.good_id",$data['good_id']);
            })
            ->when($data['wb_app_id'],function($query) use ($data){
                return $query->where('page_link.wb_app_id',$data['wb_app_id']);
            })
            ->when(!in_array($roles_id,$this->rolesArr),function($query) use ($userid){
                return $query->where("jd_page_link.userid",$userid);
            })->select("jd_page_link.key","jd_page_link.pid","jd_page_link.name","jd_page_link.img","page_img.name as i_name","jd_page_link.good_id","jd_page_link.wb_app_name")
            ->get()->each(function($query) {
                $query->transfer_url = $this->jdopen.$query->key;
                $query->good_id = $query->good_id." ";
                return $query;
            })->toarray();
        if (!$result) {
            return redirect()->to(route('admin.resource.wbToJdIndex'))->with(['status' => '没有数据']);
        }
        $fileName = "微博-京东落地页配置-". date("Y_m_d_H_i_s") .".xls";
        $row = [['key'=>'key值','pid'=>'pid','name'=>'名称','img'=>'图片素材','i_name'=>'图片名称','good_id'=>'商品id','wb_app_name'=>'所属微博','transfer_url'=>'落地页链接(用于投放)']];
        return Excel::download(new Export($row,$result), $fileName);
    }

    /**
     * 京东联盟key添加
     */
    public function wbToJdKeyCreateForm(){
        return view("admin.resource.landpage.wbToJdKeyCreateForm");
    }
    public function wbToJdKeyCreate(Request $request){
        $data = $request->all(['union_name','union_id','key']);
        if (!$data['union_name'] || !$data['union_id'] || !$data['key']){
            return back()->withErrors('表格中参数必传');
        }
        $userData = \Auth::user();
        $userid = $userData['id'];

        $insert['union_name'] = $data['union_name'];
        $insert['union_id'] = $data['union_id'];
        $insert['key'] = $data['key'];
        $insert['user_id'] = $userid;

        JdTokenModel::where("union_id",$insert['union_id'])->update(['status'=>1]);
        JdTokenModel::create($insert);
        return redirect()->to(route('admin.resource.wbToJdIndex'))->with(['status' => '添加联盟KEY成功']);

    }

//=====================微博-拼多多 落地页列表=============
    //微博-拼多多落地页
    public function wbToPddIndex(){
        $userData = \Auth::user();
        $roles_id = $userData['Roles'][0]['id'];
        $userid = $userData['id'];
        //查询当前用户管理的微博账号
        $wbList = WbAppsModel::query()
            ->when(!in_array($roles_id,$this->rolesArr),function($query) use ($userid){
                return $query->where("userid",$userid);
            })->get()->toarray();
        $is_role = 0;
        if (in_array($roles_id,$this->rolesArr)){
            $is_role = 1;
        }
        return view("admin.resource.landpage.wbToPddIndex")->with("wbList",$wbList)->with('is_role',$is_role);
    }
    public function wbToPddIndexList(Request $request){
        $userData = \Auth::user();
        $roles_id = $userData['Roles'][0]['id'];
        $userid = $userData['id'];

        $data = $request->all(['key','pid','name','good_sign','wb_app_id']);
        $model = PddPageLinkModel::from("pdd_page_link as a")->leftjoin("admin as b","a.userid","=","b.id")->orderby("a.id","desc")->where("a.platform",1);
        $result = $model->when($data['key'],function($query) use ($data){
            return $query->where("a.key",$data['key']);
        })
            ->when($data['name'],function ($query) use ($data){
                return $query->where("a.name","like","%".$data['name']."%");
            })
            ->when($data['good_sign'],function ($query) use ($data){
                return $query->where("a.good_sign",$data['good_sign']);
            })
            ->when($data['wb_app_id'],function($query) use ($data){
                return $query->where('a.wb_app_id',$data['wb_app_id']);
            })
            ->when(!in_array($roles_id,$this->rolesArr),function($query) use ($userid){
                return $query->where("a.userid",$userid);
            })
            ->select("a.*","b.name as create_name")->paginate($request->get('limit', self::ADMIN_PAGE_NUM))->toArray();
        foreach($result['data'] as $key => &$value){
            $value['transfer_url'] = $this->pddopen . $value['key'];
        }
        $res = [
            'code'  => 0,
            'msg'   => '',
            'count' => $result['total'],
            'data'  => $result['data']
        ];
        return response()->json($res);
    }

    /**
     * 拼多多落地页添加
     */
    public function wbToPddIndexCreateForm(){
        $userData = \Auth::user();
        $roles_id = $userData['Roles'][0]['id'];
        $userid = $userData['id'];
        if (!in_array($roles_id,$this->rolesArr)){
            $wbList = WbAppsModel::where('userid',$userid)->get()->toarray();
            $pddList = PddTokenModel::where("userid",$userid)->get()->toarray();
        }else{
            $wbList = WbAppsModel::get()->toarray();
            $pddList = PddTokenModel::get()->toarray();
        }
        return view("admin.resource.landpage.wbToPddIndexCreateForm")->with("wbList",$wbList)->with("pddList",$pddList);
    }
    public function wbToPddIndexCreate(Request $request){
        $data = $request->all(['name','img_id','pdd_app_id','good_id','wb_app_name','skip','skip_time']);
        if (!$data['name'] || !$data['union_id'] || !$data['wb_app_name'] || !$data['good_id']){
            return back()->withErrors('参数不全!');
        }
        if ($data['skip'] && !$data['skip_time']){
            return back()->withErrors('选择自动跳转，时间必填，不能为零!');
        }

        $userData = \Auth::user();
        $userid = $userData['id'];
        //查询微博账户
        $wb_app_info = WbAppsModel::where("app_account",$data['wb_app_name'])->where("userid",$userid)->first();
        if(!$wb_app_info){
            return back()->withErrors('该账户还未添加，前往微博应用进行添加!');
        }
        if ($wb_app_info['is_open'] == 0){
            return back()->withErrors('该账户还未联调，前往微博应用进行联调!');
        }
        //判断是否有落地页
        if ($data['img_id']){
            //查询图片id
            $img = PageImgModel::where("id",$data['img_id'])->where("userid",$userid)->first();
            if (!$img){
                return back()->withErrors('落地页图片不属于本账号或素材id不对，请添加素材落地页!');
            }
            if ($img['status'] == 2){
                return back()->withErrors('该落地页图片已隐藏，如使用请修改落地页素材状态!');
            }
        }

        $key = $this->make_password();


        $url = "http://api.tbk.dingdanxia.com/jd/by_unionid_promotion";
        $param['apikey'] = config("param.taobao.apikey");
        $param['materialId'] = $data['good_id'];
        $param['unionId'] = $data['union_id'];
        $param['positionId'] = time() . rand(10000,99999);

        $request_1 = Http::post($url,$param);
        if ($request_1->getStatusCode() != 200){
            #转链请求失败
            echo '[订单侠-京东获取转链失败-1]';die;
        }

        $requestRes = json_decode($request_1->getBody()->getContents(),true);
        if ($requestRes['code'] == 200 && isset($requestRes['data']['shortURL'])){
            $short_url = $requestRes['data']['shortURL'];
        }


        $wb_app_id = $wb_app_info['id'];
        $in_data['key'] = $key;
        $in_data['name'] = $data['name'];
        $in_data['img_id'] = $data['img_id']??0;
        $in_data['img'] = $img['img']??'';
        $in_data['good_id'] = $data['good_id'];
        $in_data['pid'] = $param['positionId'];
        $in_data['short_url'] = $short_url??'';
        $in_data['wb_app_id'] = $wb_app_id;
        $in_data['wb_app_name'] = $data['wb_app_name'];
        $in_data['union_id'] = $data['union_id'];
        $in_data['skip'] = $data['skip']??0;
        $in_data['skip_time'] =  $data['skip'] == 0 ? 0 : $data['skip_time'];
        $in_data['userid'] = $userid;
        $in_data['platform'] = 1;

        JdPageLinkModel::create($in_data);
        //添加redis缓存
        $redis_key = "zswx_jd_page_link:".$key;
        Redis::set($redis_key,json_encode($in_data));

        return redirect()->to(route('admin.resource.wbToJdIndex'))->with(['status' => '转链成功']);
    }


//=====================uc-淘宝-落地页列表=============
    //落地页
    public function ucIndex(){
        return view("admin.resource.uclandpage.index");
    }
    public function ucIndexList(Request $request){
        $userData = \Auth::user();
        $roles_id = $userData['Roles'][0]['id'];
        $userid = $userData['id'];

        $data = $request->all(['pid','key','name','good_id']);
        $model = PageLinkModel::from("page_link as a")->leftjoin("admin as b","a.userid","=","b.id")->orderby("a.id","desc")->where("a.platform",2);
        $result = $model->when($data['pid'],function($query) use ($data){
            return $query->where("a.pid",$data['pid']);
        })
            ->when($data['key'],function($query) use ($data){
                return $query->where("a.key",$data['key']);
            })
            ->when($data['name'],function ($query) use ($data){
                return $query->where("a.name","like","%".$data['name']."%");
            })
            ->when($data['good_id'],function ($query) use ($data){
                return $query->where("a.good_id",$data['good_id']);
            })
            ->when(!in_array($roles_id,$this->rolesArr),function($query) use ($userid){
                return $query->where("a.userid",$userid);
            })
            ->select("a.*","b.name as create_name")->paginate($request->get('limit', self::ADMIN_PAGE_NUM))->toArray();
        foreach($result['data'] as $key => &$value){
            $value['transfer_url'] = $this->tbopen . $value['key'];
        }
        $res = [
            'code'  => 0,
            'msg'   => '',
            'count' => $result['total'],
            'data'  => $result['data']
        ];
        return response()->json($res);
    }
    //添加
    public function ucCreateForm(){
        return view("admin.resource.uclandpage.createForm");
    }
    public function ucCreate(Request $request){
        $data = $request->all(['name','img_id','pid','good_id','link','skip','skip_time']);
        if (!$data['name'] || !$data['pid'] || !$data['link']){
            return back()->withErrors('参数不全!');
        }
        if ($data['skip'] && !$data['skip_time']){
            return back()->withErrors('选择自动跳转，时间必填，不能为零!');
        }

        $userData = \Auth::user();
        $userid = $userData['id'];

        //判断是否有落地页
        if ($data['img_id']){
            //查询图片id
            $img = PageImgModel::where("id",$data['img_id'])->where("userid",$userid)->first();
            if (!$img){
                return back()->withErrors('落地页图片不属于本账号或素材id不对，请添加素材落地页!');
            }
            if ($img['status'] == 2){
                return back()->withErrors('该落地页图片已隐藏，如使用请修改落地页素材状态!');
            }
        }

        //判断监测链接是否正确
        if(!strstr($data['link'],"s.click.")){
            return back()->withErrors('监测链接不正确，必须为https://s.click.taobao.com开头!');
        }
        $key = $this->make_password();

        $in_data['key'] = $key;
        $in_data['name'] = $data['name'];
        $in_data['img_id'] = $data['img_id']??0;
        $in_data['img'] = $img['img']??'';
        $in_data['pid'] = trim($data['pid']);
        $in_data['good_id'] = $data['good_id'];
        $in_data['link'] = trim($data['link']);
        $in_data['skip'] = $data['skip']??0;
        $in_data['skip_time'] =  $data['skip'] == 0 ? 0 : $data['skip_time'];
        $in_data['userid'] = $userid;
        $in_data['platform'] = 2;

        PageLinkModel::create($in_data);
        //添加redis缓存
        $redis_key = "zswx_page_link:".$key;
        Redis::set($redis_key,json_encode($in_data));

        return redirect()->to(route('admin.resource.ucIndex'))->with(['status' => '转链成功']);

    }
    //编辑
    public function ucEditForm(Request $request){
        $id = $request->id;
        if (!$id){
            return back()->withErrors('缺少参数');
        }
        $data = PageLinkModel::where("id",$id)->first();

        $userData = \Auth::user();
        $roles_id = $userData['Roles'][0]['id'];

        $is_role = 0;
        if (in_array($roles_id,$this->rolesArr)){
            $is_role = 1;
        }
        return view("admin.resource.uclandpage.edit")->with('info',$data)->with("is_role",$is_role);
    }
    public function ucEdit(Request $request){
        $data = $request->all();
        if (!$data['id']){
            return back()->withErrors('缺少参数');
        }
        if ($data['skip'] && !$data['skip_time']){
            return back()->withErrors('选择自动跳转，时间必填，不能为零!');
        }

        $userData = \Auth::user();
        $userid = $userData['id'];
        $roles_id = $userData['Roles'][0]['id'];
        $is_role = 0;
        if (in_array($roles_id,$this->rolesArr)){
            $is_role = 1;
        }

        //判断落地页
        if ($data['img_id']){
            $img = PageImgModel::where("id",$data['img_id'])->where("userid",$userid)->first();
            if (!$img && $is_role == 0){
                return back()->withErrors('落地页图片不属于本账号或素材id不对，请添加素材落地页!');
            }
            if ($img['status'] == 2){
                return back()->withErrors('该落地页图片已隐藏，如使用请修改落地页素材状态!');
            }
        }
        $update_data['img'] = $img['img']??'';
        $update_data['img_id'] = $data['img_id']??0;
        $update_data['skip'] = $data['skip']??0;
        $update_data['skip_time'] = $data['skip'] == 0 ? 0 : $data['skip_time'];
        #监测链接
        if (isset($data['link'])){
            $update_data['link'] = $data['link'];
        }
        #pid
        if (isset($data['pid'])){
            $update_data['pid'] = $data['pid'];
        }

        PageLinkModel::where("id",$data['id'])->update($update_data);

        $info = PageLinkModel::where("id",$data['id'])->first();
        $redis_key = "zswx_page_link:".$info['key'];
        Redis::set($redis_key,json_encode($info));
        return redirect()->to(route('admin.resource.ucIndex'))->with(['status' => '编辑uc落地页成功']);
    }

    //导出
    public function downUcLandpage(Request $request){
        $data = $request->all();
        $authData = \Auth::user();
        $userid = $authData['id'];
        $roles_id = $authData['roles'][0]['id'];

        $model = PageLinkModel::leftJoin("page_img",'page_img.id','=','page_link.img_id')->orderby("page_link.id","desc")->where('page_link.platform',2);
        $result = $model->when($data['pid'],function($query) use ($data){
            return $query->where("page_link.pid",$data['pid']);
        })
            ->when($data['key'],function($query) use ($data){
                return $query->where("page_link.key",$data['key']);
            })
            ->when($data['name'],function ($query) use ($data){
                return $query->where("page_link.name","like","%".$data['name']."%");
            })
            ->when($data['good_id'],function ($query) use ($data){
                return $query->where("page_link.good_id",$data['good_id']);
            })
            ->when(!in_array($roles_id,$this->rolesArr),function($query) use ($userid){
                return $query->where("page_link.userid",$userid);
            })->select("page_link.key","page_link.name","page_link.img","page_img.name as i_name","page_link.pid","page_link.good_id","page_link.link")
            ->get()->each(function($query) {
                $query->transfer_url = $this->tbopen.$query->key;
                $query->good_id = $query->good_id." ";
                return $query;
            })->toarray();
        if (!$result) {
            return redirect()->to(route('admin.resource.index'))->with(['status' => '没有数据']);
        }
        $fileName = "uc-落地页配置-". date("Y_m_d_H_i_s") .".xls";
        $row = [['key'=>'key值','name'=>'名称','img'=>'图片素材','i_name'=>'图片名称','pid'=>'pid','good_id'=>'商品id','link'=>'监测链接','transfer_url'=>'落地页链接(用于投放)']];
        #Excel::store(new Export($row,$result),$fileName );
        return Excel::download(new Export($row,$result), $fileName);
    }

//=====================uc-京东-落地页列表=============
    //uc-京东落地页
    public function ucToJdIndex(){
        $userData = \Auth::user();
        $roles_id = $userData['Roles'][0]['id'];
        $userid = $userData['id'];
        //查询当前用户管理的微博账号
        $wbList = WbAppsModel::query()
            ->when(!in_array($roles_id,$this->rolesArr),function($query) use ($userid){
                return $query->where("userid",$userid);
            })->get()->toarray();
        $is_role = 0;
        if (in_array($roles_id,$this->rolesArr)){
            $is_role = 1;
        }
        return view("admin.resource.uclandpage.ucToJdIndex")->with("wbList",$wbList)->with('is_role',$is_role);
    }
    public function ucToJdList(Request $request){
        $userData = \Auth::user();
        $roles_id = $userData['Roles'][0]['id'];
        $userid = $userData['id'];

        $data = $request->all(['key','union_id','name','good_id']);
        $model = JdPageLinkModel::from("jd_page_link as a")->leftjoin("admin as b","a.userid","=","b.id")->orderby("a.id","desc")->where("a.platform",2);
        $result = $model->when($data['key'],function($query) use ($data){
            return $query->where("a.key",$data['key']);
        })
            ->when($data['name'],function ($query) use ($data){
                return $query->where("a.name","like","%".$data['name']."%");
            })
            ->when($data['union_id'],function ($query) use ($data){
                return $query->where("a.union_id",$data['union_id']);
            })
            ->when($data['good_id'],function ($query) use ($data){
                return $query->where("a.good_id",$data['good_id']);
            })
            ->when(!in_array($roles_id,$this->rolesArr),function($query) use ($userid){
                return $query->where("a.userid",$userid);
            })
            ->select("a.*","b.name as create_name")->paginate($request->get('limit', self::ADMIN_PAGE_NUM))->toArray();
        foreach($result['data'] as $key => &$value){
            $value['transfer_url'] = $this->jdopen . $value['key'];
        }
        $res = [
            'code'  => 0,
            'msg'   => '',
            'count' => $result['total'],
            'data'  => $result['data']
        ];
        return response()->json($res);
    }
    //添加
    public function ucToJdCreateForm(){
        $userData = \Auth::user();
        $roles_id = $userData['Roles'][0]['id'];
        $userid = $userData['id'];
        if (!in_array($roles_id,$this->rolesArr)){
            $jdList = JdTokenModel::where("user_id",$userid)->get()->toarray();
        }else{
            $jdList = JdTokenModel::get()->toarray();
        }
        return view("admin.resource.uclandpage.ucToJdCreateForm")->with("jdList",$jdList);
    }
    public function ucToJdCreate(Request $request){
        $data = $request->all(['name','img_id','good_id','skip','skip_time','union_id']);
        if (!$data['name'] ){
            return back()->withErrors('参数不全!');
        }
        if ($data['skip'] && !$data['skip_time']){
            return back()->withErrors('选择自动跳转，时间必填，不能为零!');
        }

        $userData = \Auth::user();
        $userid = $userData['id'];

        //判断是否有落地页
        if ($data['img_id']){
            //查询图片id
            $img = PageImgModel::where("id",$data['img_id'])->where("userid",$userid)->first();
            if (!$img){
                return back()->withErrors('落地页图片不属于本账号或素材id不对，请添加素材落地页!');
            }
            if ($img['status'] == 2){
                return back()->withErrors('该落地页图片已隐藏，如使用请修改落地页素材状态!');
            }
        }

        $key = $this->make_password();

        $url = "http://api.tbk.dingdanxia.com/jd/by_unionid_promotion";
        $param['apikey'] = config("param.taobao.apikey");
        $param['materialId'] = $data['good_id'];
        $param['unionId'] = $data['union_id'];
        $param['positionId'] = time() . rand(10000,99999);

        $request_1 = Http::post($url,$param);
        if ($request_1->getStatusCode() != 200){
            #转链请求失败
            echo '[订单侠-京东获取转链失败-1]';die;
        }

        $requestRes = json_decode($request_1->getBody()->getContents(),true);
        if ($requestRes['code'] == 200 && isset($requestRes['data']['shortURL'])){
            $short_url = $requestRes['data']['shortURL'];
        }

        $in_data['key'] = $key;
        $in_data['name'] = $data['name'];
        $in_data['img_id'] = $data['img_id']??0;
        $in_data['img'] = $img['img']??'';
        $in_data['short_url'] = $short_url??'';
        $in_data['pid'] = $param['positionId']??0;
        $in_data['union_id'] = $data['union_id']??'';
        $in_data['good_id'] = $data['good_id'];
        $in_data['skip'] = $data['skip']??0;
        $in_data['skip_time'] =  $data['skip'] == 0 ? 0 : $data['skip_time'];
        $in_data['userid'] = $userid;
        $in_data['platform'] = 2;

        JdPageLinkModel::create($in_data);
        //添加redis缓存
        $redis_key = "zswx_jd_page_link:".$key;
        Redis::set($redis_key,json_encode($in_data));

        return redirect()->to(route('admin.resource.ucToJdIndex'))->with(['status' => '转链成功']);

    }
    //编辑
    public function ucToJdEditForm(Request $request){
        $id = $request->id;
        if (!$id){
            return back()->withErrors('缺少参数');
        }
        $data = JdPageLinkModel::where("id",$id)->first();

        $userData = \Auth::user();
        $roles_id = $userData['Roles'][0]['id'];

        $is_role = 0;
        if (in_array($roles_id,$this->rolesArr)){
            $is_role = 1;
        }
        return view("admin.resource.uclandpage.ucToJdEditForm")->with('info',$data)->with("is_role",$is_role);
    }
    public function ucToJdEdit(Request $request){
        $data = $request->all();
        if (!$data['id']){
            return back()->withErrors('缺少参数');
        }
        if ($data['skip'] && !$data['skip_time']){
            return back()->withErrors('选择自动跳转，时间必填，不能为零!');
        }

        $userData = \Auth::user();
        $userid = $userData['id'];
        $roles_id = $userData['Roles'][0]['id'];
        $is_role = 0;
        if (in_array($roles_id,$this->rolesArr)){
            $is_role = 1;
        }

        //判断落地页
        if ($data['img_id']){
            $img = PageImgModel::where("id",$data['img_id'])->where("userid",$userid)->first();
            if (!$img && $is_role == 0){
                return back()->withErrors('落地页图片不属于本账号或素材id不对，请添加素材落地页!');
            }
            if ($img['status'] == 2){
                return back()->withErrors('该落地页图片已隐藏，如使用请修改落地页素材状态!');
            }
        }
        $update_data['img'] = $img['img']??'';
        $update_data['img_id'] = $data['img_id']??0;
        $update_data['skip'] = $data['skip']??0;
        $update_data['skip_time'] = $data['skip'] == 0 ? 0 : $data['skip_time'];

        JdPageLinkModel::where("id",$data['id'])->update($update_data);

        $info = JdPageLinkModel::where("id",$data['id'])->first();
        $redis_key = "zswx_jd_page_link:".$info['key'];
        Redis::set($redis_key,json_encode($info));
        return redirect()->to(route('admin.resource.ucToJdIndex'))->with(['status' => '编辑uc-京东 落地页成功']);
    }

    //导出
    public function ucToJdDownUcLandpage(Request $request){
        $data = $request->all();
        $authData = \Auth::user();
        $userid = $authData['id'];
        $roles_id = $authData['roles'][0]['id'];

        $model = JdPageLinkModel::leftJoin("page_img",'page_img.id','=','jd_page_link.img_id')->orderby("jd_page_link.id","desc")->where('jd_page_link.platform',2);
        $result = $model->when($data['key'],function($query) use ($data){
            return $query->where("page_link.key",$data['key']);
        })
            ->when($data['name'],function ($query) use ($data){
                return $query->where("page_link.name","like","%".$data['name']."%");
            })
            ->when($data['union_id'],function ($query) use ($data){
                return $query->where("a.union_id",$data['union_id']);
            })
            ->when($data['good_id'],function ($query) use ($data){
                return $query->where("page_link.good_id",$data['good_id']);
            })
            ->when(!in_array($roles_id,$this->rolesArr),function($query) use ($userid){
                return $query->where("jd_page_link.userid",$userid);
            })->select("jd_page_link.key","jd_page_link.name","jd_page_link.img","page_img.name as i_name","jd_page_link.good_id")
            ->get()->each(function($query) {
                $query->transfer_url = $this->jdopen.$query->key;
                $query->good_id = $query->good_id." ";
                return $query;
            })->toarray();
        if (!$result) {
            return redirect()->to(route('admin.resource.ucToJdIndex'))->with(['status' => '没有数据']);
        }
        $fileName = "uc-京东落地页配置-". date("Y_m_d_H_i_s") .".xls";
        $row = [['key'=>'key值','name'=>'名称','img'=>'图片素材','i_name'=>'图片名称','good_id'=>'商品id','transfer_url'=>'落地页链接(用于投放)']];
        return Excel::download(new Export($row,$result), $fileName);
    }

//=======================uc-账户========================
    //账户
    public function ucAccountIndex(){
        return view("admin.resource.uc.index");
    }
    public function ucAccountList(Request $request){
        $userData = \Auth::user();
        $roles_id = $userData['Roles'][0]['id'];
        $userid = $userData['id'];

        $data = $request->all(['username','nickname','account_id']);
        $model = UcAppsModel::from("uc_apps as a")->leftjoin("admin as b","a.userid","=","b.id")->orderBy("a.id",'desc');
        if ($data['username']){
            $model->where('a.username',"like","%".$data['username']."%");
        }
        if ($data['nickname']){
            $model->where("a.nickname","like","%".$data['nickname']."%");
        }
        if ($data['account_id']){
            $model->where("a.account_id",$data['account_id']);
        }
        if (!in_array($roles_id,$this->rolesArr)){
            $model->where("a.userid",$userid);
        }
        $result = $model->select("a.*","b.name as create_name")->paginate($request->get('limit', self::ADMIN_PAGE_NUM))->toArray();

        $res = [
            'code'  => 0,
            'msg'   => '',
            'count' => $result['total'],
            'data'  => $result['data']
        ];
        return response()->json($res);
    }
    //添加
    public function ucAccountCreateForm(){
        return view("admin.resource.uc.createForm");
    }
    public function ucAccountCreate(Request $request){
        $data = $request->all(['nickname',"username","password","token"]);
        $userData = \Auth::user();
        $roles_id = $userData['Roles'][0]['id'];
        $userid = $userData['id'];

        $in_data['nickname'] = $data['nickname']??'';
        $in_data['username'] = $data['username']??'';
        $in_data['password'] = $data['password']??'';
        $in_data['token'] = $data['token']??'';
        $in_data['userid'] = $userid;
        $in_data['status'] = 2;
        UcAppsModel::create($in_data);
        return redirect()->to(route('admin.resource.ucAccountIndex'))->with(['status' => '添加成功']);
    }
    //编辑
    public function ucAccountEditForm(Request $request){
        $id = $request->id;
        if (!$id){
            return back()->withErrors('缺少参数');
        }
        $data = UcAppsModel::where("id",$id)->first();

        return view("admin.resource.uc.edit")->with('info',$data);
    }
    public function ucAccountEdit(Request $request){
        $data = $request->all(['id','nickname',"username","password","token"]);


        $in_data['nickname'] = $data['nickname']??'';
        $in_data['username'] = $data['username']??'';
        $in_data['password'] = $data['password']??'';
        $in_data['token'] = $data['token']??'';

        UcAppsModel::where("id",$data['id'])->update($in_data);
        return redirect()->to(route('admin.resource.ucAccountIndex'))->with(['status' => '编辑成功']);
    }
    //联调uc账户
    public function ucAccountSetInfo(Request $request){
        $id = $request->get("id");
        $ucInfo = UcAppsModel::where("id",$id)->first();
        $url = "https://e.uc.cn/shc/api/account/getAccount";
        $param['json'] = [
            'header' => [
                'username' => $ucInfo['username'],
                'password' => $ucInfo['password'],
                'token' => $ucInfo['token'],
            ]
        ];
        $request = (new \GuzzleHttp\Client())->post($url, $param);
        if ($request->getStatusCode() != 200){
            Log::error('【uc-获取账号信息联调-1】-- 接口请求失败！'. json_encode($param));
            return response()->json([
                'code' => self::RESPONSE_CODE_ERROR,
                'msg' => '获取接口失败，联系技术人员!',
            ]);
        }
        $requestRes = json_decode($request->getBody()->getContents(), true);
        if (isset($requestRes['body']['accountInfoType']['accountId'])){
            $re = $requestRes['body']['accountInfoType'];

            $up_data['account_id'] = $re['accountId']??'';
            $up_data['uc_user_id'] = $re['userId']??'';
            $up_data['company_name'] = $re['companyName']??'';
            $up_data['site_name'] = $re['siteName']??'';
            $up_data['site_url'] = $re['siteUrl']??'';
            $up_data['status'] = 1;
            UcAppsModel::where("id",$id)->update($up_data);
            return response()->json([
                'code' => self::RESPONSE_CODE_SUCCESS,
                'msg'  => "联调成功！",
            ]);
        }
        return response()->json([
            'code' => self::RESPONSE_CODE_ERROR,
            'msg' => '联调失败，联系技术人员!',
        ]);


    }
//=====================落地页素材列表=============
    //落地页素材
    public function materialIndex(){
        return view("admin.resource.material.materialIndex");
    }
    //落地页素材列表
    public function materialList(Request $request){
        $data = $request->all(['name','materialStatus']);

        $userData = \Auth::user();
        $roles_id = $userData['roles'][0]['id'];
        $userid = $userData['id'];

        $model = PageImgModel::from("page_img as a")->leftjoin("admin as b","a.userid","=","b.id")->orderBy("a.id","desc");
        $result = $model->when($data['name'],function($query) use ($data){
                    return $query->where("a.name","like",'%'.$data['name'].'%');
                })
                ->when(!in_array($roles_id,$this->rolesArr),function($query) use ($userid){
                    return $query->where("a.userid",$userid);
                })
                ->when($data['materialStatus'] > -1,function($query) use ($data){
                    return $query->where("a.status",$data['materialStatus']);
                })
                ->select("a.*","b.name as create_name")->paginate($request->get('limit', self::ADMIN_PAGE_NUM))->toArray();
        $res = [
            'code'  => 0,
            'msg'   => '',
            'count' => $result['total'],
            'data'  => $result['data']
        ];
        return response()->json($res);
    }
    //添加落地页素材页面
    public function materialCreateForm(){
        return view("admin.resource.material.createForm");
    }
    //添加落地页素材
    public function materialCreate(Request $request){
        $data = $request->all();
        if (!$data['name'] || !$data['img']){
            return back()->withErrors('参数不全，请刷新后重新上传图片');
        }
        $userData = \Auth::user();
        $userid = $userData['id'];

        $in_data['userid'] = $userid;
        $in_data['img'] = $data['img'];
        $in_data['name'] = $data['name'];
        PageImgModel::create($in_data);
        return redirect()->to(route('admin.resource.materialIndex'))->with(['status' => '添加落地页素材成功']);

    }
    //添加图片
    public function materialCreateImg(Request $request){
        $status = 0;

        if ($_POST) {
            //上传图片具体操作
            $file_name = $_FILES['file']['name'];
            //$file_type = $_FILES["file"]["type"];
            $file_tmp = $_FILES["file"]["tmp_name"];
            $file_error = $_FILES["file"]["error"];
            $file_size = $_FILES["file"]["size"];

            if ($file_error > 0) { // 出错
                $message = $file_error;
            } else{
                $date = date('Ymd');
                $file_name_arr = explode('.', $file_name);
                $new_file_name = date('YmdHis') . "_" . $this->make_password() . '.' . $file_name_arr[1];
                $path = "upload/".$date."/";
                $file_path = $path . $new_file_name;
                if (file_exists($file_path)) {
                    $message = "此文件已经存在啦";
                } else {
                    //TODO 判断当前的目录是否存在，若不存在就新建一个!
                    if (!is_dir($path)){mkdir($path,0777,true);}
                    $upload_result = move_uploaded_file($file_tmp, $file_path);
                    //此函数只支持 HTTP POST 上传的文件
                    if ($upload_result) {
                        $status = 1;
                        $message = $file_path;
                    } else {
                        $message = "文件上传失败，请稍后再尝试";
                    }
                }
            }
        } else {
            $message = "参数错误";
        }

        $result = array(
            'status' => $status,
            'message' =>$message,
            'data' =>[],
        );
        exit(json_encode($result));
    }
    //修改图片素材状态
    public function materialState(Request $request){
        $id = $request->get('id');
        $count = PageLinkModel::where("img_id",$id)->count();
        if ($count){
            return response()->json([
                'code' => self::RESPONSE_CODE_ERROR,
                'msg' => '该素材在使用，不可关闭!',
            ]);
        }
        $info = PageImgModel::where("id",$id)->first();
        if ($info['status'] == 1){
            PageImgModel::where("id",$id)->update(['status'=>2]);
        }else{
            PageImgModel::where("id",$id)->update(['status'=>1]);
        }
        return response()->json([
            'code' => self::RESPONSE_CODE_SUCCESS,
            'msg' => '更新成功!',
        ]);
    }

    //=====================微博应用=============
    //微博首页
    public function wbIndex(){
        $userData = \Auth::user();
        $userid = $userData['id'];
        $roles_id = $userData['roles'][0]['id'];
        $is_role = 0;
        if (in_array($roles_id,$this->rolesArr)){
            $is_role = 1;
        }
        return view("admin.resource.wb.index")->with("userid",$userid)->with("is_role",$is_role);
    }
    public function wbIndexList(Request $request){
        $model = WbAppsModel::from("wb_apps as a")->leftjoin("admin as b","a.userid","=","b.id");

        $userData = \Auth::user();
        $roles_id = $userData['Roles'][0]['id'];
        $userid = $userData['id'];

        if ($request->get('app_account')) {
            $model->where('a.app_account', 'like', '%' . $request->get('app_account') . '%');
        }
        if ($request->get('app_number')) {
            $model->where('a.app_number',  $request->get('app_number'));
        }
        if (!in_array($roles_id,$this->rolesArr)){
            $model->where("a.userid",$userid);
        }
        $result = $model->orderBy('a.id', 'desc')->select("a.*","b.name as create_name")
            ->paginate($request->get('limit', self::ADMIN_PAGE_NUM))->toArray();
        $data = [
            'code'  => 0,
            'msg'   => '',
            'count' => $result['total'],
            'data'  => $result['data']
        ];
        return response()->json($data);
    }
    //创建页面
    public function wbCreateForm(){
        return view("admin.resource.wb.createForm");
    }
    //创建
    public function wbCreate(Request  $request){
        $data = $request->except(['s','_token']);
        $userData = \Auth::user();
        $userid = $userData['id'];
        $data['userid'] = $userid;
        $where['userid'] = $userid;
        $where['app_account'] = $data['app_account'];
        $info = WbAppsModel::where($where)->frist();
        if ($info){
            return redirect()->to(route('admin.resource.wb.wbCreateForm'))->with(['status' => '该账号已经存在']);
        }
        WbAppsModel::create($data);
        return redirect()->to(route('admin.resource.wbIndex'))->with(['status' => '添加账号成功']);
    }
    //编辑页面
    public function wbEditFrom($id){
        $weibo = WbAppsModel::findOrFail($id);
        return view('admin.resource.wb.editForm')->with('weibo', $weibo);
    }
    public function wbEdit(Request $request){
        $data = $request->all();
        $id = $data['id'];
        $app_account = $data['app_account']??'';
        $app_password = $data['app_password']??'';
        if ($app_account){
            $info = WbAppsModel::where("app_account",$app_account)->first();
            if ($info){
                return redirect()->to(route('admin.weibo.index'))->with(['status' => '该账户已经绑定，请确认']);
            }
            $up_data['app_account'] = $app_account;
        }
        $up_data['app_password'] = $app_password;
        WbAppsModel::where("id",$id)->update($up_data);
        return redirect()->to(route('admin.resource.wbIndex'))->with(['status' => '更新成功']);
    }
    //编辑微博应用基本信息 页面
    public function wbEditInfo($id){
        $weibo = WbInfoModel::where("wb_app_id",$id)->first();
        $tbList = AuthIdsModel::get()->toarray();
        $wb_app = WbAppsModel::where("id",$id)->first();
        return view("admin.resource.wb.editInfo")->with('weibo',$weibo)->with('tbList',$tbList)->with("wb_app_id",$id)->with("wb_app",$wb_app);
    }
    //编辑
    public function wbInfoEdit(Request $request){
        $group_name = $request->get('group_name');
        $tb_auth_id = $request->get('tb_auth_id');
        $product = $request->get('product');
        $wb_app_id = $request->get('wb_app_id');
        $account = $request->get('account');
        $password = $request->get('password');
        $agent = $request->get('agent');
        $status = $request->get('status');

        $data = [];
        if ($tb_auth_id){
            $data['tb_auth_id'] = $tb_auth_id;
            $auth_name = AuthIdsModel::where("id",$tb_auth_id)->value('auth_name');
            $data['tb_auth_name'] = $auth_name;
        }
        if ($group_name) $data['group_name'] = $group_name;
        if ($product) $data['product'] = $product;
        if ($account) $data['account'] = $account;
        if ($password) $data['password'] = $password;
        if ($agent) $data['agent'] = $agent;
        if ($status) $data['status'] = $status;
        $data['wb_app_id'] = $wb_app_id;
        $data['app_number'] = WbAppsModel::where("id",$wb_app_id)->value('app_number');
        if ($data){
            $count = WbInfoModel::where("wb_app_id",$wb_app_id)->count();
            if ($count){
                WbInfoModel::where("wb_app_id",$wb_app_id)->update($data);
            }else{
                WbInfoModel::create($data);
            }
        }
        $res = [
            'msg' => '修改成功',
        ];
        return response()->json($res);
    }

    //头条端======================================================================================
    /**
     * 头条-pdd-落地页列表
     */
    public function TtPddMaterialIndex(){
        return view("admin.resource.tt.pdd.ttPddMaterial");
    }

    /**
     * 头条-pdd-落地页列表
     */
    public function TtPddMaterialList(Request $request){
        $userData = \Auth::user();
        $roles_id = $userData['Roles'][0]['id'];
        $userid = $userData['id'];

        $data = $request->all(['key','pid','name','good_sign','goods_id']);
        $model = PddPageLinkModel::from("pdd_page_link as a")->leftjoin("admin as b","a.userid","=","b.id")->orderby("a.id","desc");
        $result = $model->when($data['key'],function($query) use ($data){
            return $query->where("a.key",$data['key']);
        })
            ->when($data['name'],function ($query) use ($data){
                return $query->where("a.name","like","%".$data['name']."%");
            })
            ->when($data['good_sign'],function ($query) use ($data){
                return $query->where("a.good_sign",$data['good_sign']);
            })
            ->when(!in_array($roles_id,$this->rolesArr),function($query) use ($userid){
                return $query->where("a.userid",$userid);
            })
            ->select("a.*","b.name as create_name")->paginate($request->get('limit', self::ADMIN_PAGE_NUM))->toArray();
        foreach($result['data'] as $key => &$value){
            $value['transfer_url'] = $this->pddopen . $value['key'] . "&account_id=__ACCOUNTID__";
        }
        $res = [
            'code'  => 0,
            'msg'   => '',
            'count' => $result['total'],
            'data'  => $result['data']
        ];
        return response()->json($res);
    }

    /**
     * 头条-pdd-落地页添加
     */
    public function TtPddMaterialCreateFrom(){
//        $userData = \Auth::user();
//        $roles_id = $userData['Roles'][0]['id'];
//        $userid = $userData['id'];
//        if (!in_array($roles_id,$this->rolesArr)){
//            $wbList = WbAppsModel::where('userid',$userid)->get()->toarray();
//            $pddList = PddTokenModel::where("userid",$userid)->get()->toarray();
//        }else{
//            $wbList = WbAppsModel::get()->toarray();
//            $pddList = PddTokenModel::get()->toarray();
//        }
        return view("admin.resource.tt.pdd.TtPddMaterialCreateFrom");
    }

    /**
     * 头条-pdd-落地页添加
     */
    public function TtPddMaterialCreate(Request $request){
        $data = $request->all(['name','img_id','pid','good_id','skip','skip_time','mobile_url','skip_goods_id']);
        if (!$data['name'] || !$data['pid'] || !$data['good_id'] || !$data['mobile_url']){
            return back()->withErrors('参数不全!');
        }
        if ($data['skip'] && !$data['skip_time']){
            return back()->withErrors('选择自动跳转，时间必填，不能为零!');
        }

        $userData = \Auth::user();
        $userid = $userData['id'];

        //判断是否有落地页
        if ($data['img_id']){
            //查询图片id
            $img = PageImgModel::where("id",$data['img_id'])->where("userid",$userid)->first();
            if (!$img){
                return back()->withErrors('落地页图片不属于本账号或素材id不对，请添加素材落地页!');
            }
            if ($img['status'] == 2){
                return back()->withErrors('该落地页图片已隐藏，如使用请修改落地页素材状态!');
            }
        }

        $key = $this->make_password();


        #$pdd_token_id = PddTokenModel::where("auth_id",$data['pdd_app_auth_id'])->value('id');
        $in_data['key'] = $key;
        $in_data['name'] = $data['name'];
        $in_data['img_id'] = $data['img_id']??0;
        $in_data['img'] = $img['img']??'';
        $in_data['good_id'] = $data['good_id'];
        $in_data['skip_goods_id'] = $data['skip_goods_id']??'';
        $in_data['mobile_url'] = $data['mobile_url'];
        $in_data['pid'] = $data['pid'];
        $in_data['link'] = $mobile_url??'';
        #$in_data['pdd_app_id'] = $pdd_token_id;
        $in_data['skip'] = $data['skip']??0;
        $in_data['skip_time'] =  $data['skip'] == 0 ? 0 : $data['skip_time'];
        $in_data['userid'] = $userid;
        #$in_data['platform'] = 3;

        $create = PddPageLinkModel::create($in_data);
        $in_data['id'] = $create->id;
        //添加redis缓存
        $redis_key = "zswx_pdd_page_link:".$key;
        Redis::set($redis_key,json_encode($in_data));

        return redirect()->to(route('admin.resource.tt.pdd.TtPddMaterialIndex'))->with(['status' => '转链成功']);
    }

    /**
     * 修改头条-pdd-落地页
     */
    public function TtPddMaterialEditFrom(Request $request){
        $id = $request->id;
        if (!$id){
            return back()->withErrors('缺少参数');
        }
        $data = PddPageLinkModel::where("id",$id)->first();

        $userData = \Auth::user();
        $roles_id = $userData['Roles'][0]['id'];

        $is_role = 0;
        if (in_array($roles_id,$this->rolesArr)){
            $is_role = 1;
        }
        return view("admin.resource.tt.pdd.TtPddMaterialEditFrom")->with('info',$data)->with("is_role",$is_role);
    }

    /**
     * 修改头条-pdd-落地页
     */
    public function TtPddMaterialEdit(Request $request){
        $data = $request->all(['id','img_id','skip','skip_time','skip_goods_id']);

        if ($data['skip'] && !$data['skip_time']){
            return back()->withErrors('选择自动跳转，时间必填，不能为零!');
        }

        $userData = \Auth::user();
        $userid = $userData['id'];

        //判断是否有落地页
        if ($data['img_id']){
            //查询图片id
            $img = PageImgModel::where("id",$data['img_id'])->where("userid",$userid)->first();
            if (!$img){
                return back()->withErrors('落地页图片不属于本账号或素材id不对，请添加素材落地页!');
            }
            if ($img['status'] == 2){
                return back()->withErrors('该落地页图片已隐藏，如使用请修改落地页素材状态!');
            }
        }
        $info = PddPageLinkModel::where("id",$data['id'])->first();

        $in_data['img_id'] = $data['img_id']??0;
        $in_data['img'] = $img['img']??'';
        $in_data['skip_goods_id'] = $data['skip_goods_id']??'';
        $in_data['skip'] = $data['skip']??0;
        $in_data['skip_time'] =  $data['skip'] == 0 ? 0 : $data['skip_time'];

        PddPageLinkModel::where("id",$data['id'])->update($in_data);
        //添加redis缓存
        $redis_key = "zswx_pdd_page_link:".$info['key'];
        $pddInfo = PddPageLinkModel::where("id",$data['id'])->first();
        Redis::set($redis_key,json_encode($pddInfo));

        return redirect()->to(route('admin.resource.tt.pdd.TtPddMaterialIndex'))->with(['status' => '修改成功']);
    }

    /**
     * 更新缓存
     */
    public function TtPddMaterialCache(Request $request){
        $id = $request->get('id');
        $info = PddPageLinkModel::where("id",$id)->first();
        //添加redis缓存
        $redis_key = "zswx_pdd_page_link:".$info->key;
        Redis::set($redis_key,json_encode($info));
        $res = [
            'code'  => 0,
            'msg'   => '更新缓存成功',
        ];
        return response()->json($res);
    }
    /**
     * 拼多多商品id转商品sign
     */
    public function TtPddGoodsIdToSign(Request $request){
        $goods_id = $request->get('goods_id');
        $url = "http://api.tbk.dingdanxia.com/pdd/goods_search";
        $param['apikey'] = config("param.taobao.apikey");
        $param['keyword'] = $goods_id;
        $param['pid'] = '36798027_264356389';
        $param['custom_parameters'] = '1';
        #$param['pdd_auth_id'] = 36798027;
#print_r($param);die;
        $request_1 = Http::post($url,$param);
        if ($request_1->getStatusCode() != 200){
            #转链请求失败
            Log::info("[订单侠-拼多多获取goods_sign失败-1]");
        }

        $requestRes = json_decode($request_1->getBody()->getContents(),true);
        $goods_sign = '';
        if (isset($requestRes['data']) && $requestRes['data'] && $requestRes['code'] == 200){
            $goods_sign = $requestRes['data'][0]['goods_sign']??'';
        }
        return response()->json([
            'code' => self::RESPONSE_CODE_SUCCESS,
            'msg' => '请求成功!',
            'data' => [
                'goods_sign' => $goods_sign
            ]
        ]);
    }

    //媒体-快手=====================================================================================@todo
    public function ksIndex(){
        $userData = \Auth::user();
        return view("admin.resource.ks.index")->with('userid',$userData['id']);
    }
    public function ksIndexList(Request $request)
    {
        $userData = \Auth::user();
        $rolesId  = $userData['Roles'][0]['id'];
        $userid   = $userData['id'];

        $model = KsAppsModel::from("ks_apps as a")->leftjoin("admin as b","a.userid","=","b.id");
        if ($request->get('app_account')) {
            $model->where('a.app_account', 'like', '%' . $request->get('app_account') . '%');
        }
        if ($request->get('app_name')) {
            $model->where('a.app_name',  $request->get('app_name'));
        }
        if (!in_array($rolesId,$this->rolesArr)){
            $model->where('a.userid',$userid);
        }
        $result = $model->orderBy('a.id', 'desc')->select("a.*","b.name as create_name")
            ->paginate($request->get('limit', self::ADMIN_PAGE_NUM))->toArray();
        $data = [
            'code'  => 0,
            'msg'   => '',
            'count' => $result['total'],
            'data'  => $result['data']
        ];
        return response()->json($data);
    }

    public function ksEditFrom($id){
        $ks = KsAppsModel::findOrFail($id);
        return view('admin.resource.ks.editForm')->with('ks', $ks);
    }
    public function ksEdit(Request $request){
        $data = $request->all();
        $id = $data['id'];
        $app_name    = $data['app_name']??'';
        $app_account = $data['app_account']??'';
        $app_password = $data['app_password']??'';
        if ($app_account){
            $info = KsAppsModel::where("app_account",$app_account)->first();
            if ($info){
                return redirect()->to(route('admin.resource.ksIndex'))->with(['status' => '该账户已经绑定，请确认']);
            }
            $up_data['app_account'] = $app_account;
        }
        $up_data['app_name']     = $app_name;
        $up_data['app_password'] = $app_password;
        KsAppsModel::where("id",$id)->update($up_data);
        return redirect()->to(route('admin.resource.ksIndex'))->with(['status' => '更新成功']);
    }


    ###############------------------------------------------_##############################
    //生成32位key
    public function make_password( $length = 32 ){
        $str="0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ";
        $str_len = strlen($str)-1;
        $key = "";
        for($i=0;$i<$length;$i++)
        {
            $key .= $str{mt_rand(0,$str_len)};    //生成php随机数
        }
        return $key;

        // 密码字符集，可任意添加你需要的字符
        $chars = array('a', 'b', 'c', 'd', 'e', 'f', 'g', 'h',
            'i', 'j', 'k', 'l','m', 'n', 'o', 'p', 'q', 'r', 's',
            't', 'u', 'v', 'w', 'x', 'y','z', 'A', 'B', 'C', 'D',
            'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L','M', 'N', 'O',
            'P', 'Q', 'R', 'S', 'T', 'U', 'V', 'W', 'X', 'Y','Z',
            '0', '1', '2', '3', '4', '5', '6', '7', '8', '9');

        // 在 $chars 中随机取 $length 个数组元素键名
        $keys = array_rand($chars, $length);
        $password = '';
        for($i = 0; $i < $length; $i++)
        {
            // 将 $length 个数组元素连接成字符串
            $password .= $chars[$keys[$i]];
        }
        return $password;
    }
}
