<?php

namespace App\Models;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithDrawings;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use Maatwebsite\Excel\Events\AfterSheet;
use Maatwebsite\Excel\Concerns\WithEvents;

class Export  implements FromCollection, WithDrawings, WithEvents
{
    private $row;
    private $data;

    public function __construct($row,$data)
    {
        $this->row = $row;
        $this->data = $data;
    }


    /**
     * 注册事件
     * @return array
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class  => function(AfterSheet $event) {
                //设置列宽
                $event->sheet->getDelegate()->getColumnDimension('C')->setWidth(15);
                //设置行高，$i为数据行数
                for ($i = 2; $i<=1265; $i++) {
                    $event->sheet->getDelegate()->getRowDimension($i)->setRowHeight(120);
                }
            }
        ];
    }

    /**
     * 设置单元格格式 win可以、linux不可以
     * @return array
     */
    #public function columnFormats(): array
    #{
    #    return [
    #        'F' => NumberFormat::FORMAT_TEXT, //文本
    #      ];
    #}

    /**
     * 设置图片
     * @return array
     */
    public function drawings()
    {
        $result = [];
        foreach ($this->data as $k => $v) {
            $k += 2;
            if ($v['img']){
                ${'drawing' . $k} = new Drawing();
                ${'drawing' . $k}->setName('图片素材');
                ${'drawing' . $k}->setDescription('图片素材');
                //图片路径

                ${'drawing' . $k}->setPath(public_path().$v['img']);
                ${'drawing' . $k}->setHeight(150);
                //设置图片列
                ${'drawing' . $k}->setCoordinates('C' . $k);
                $result[] = ${'drawing' . $k};
            }
        }
        #print_r($result);die;
        return $result;
    }

    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        $row = $this->row;
        $data = $this->data;

        //设置表头
        foreach ($row[0] as $key => $value) {
            $key_arr[] = $key;
        }

        //输入数据
        foreach ($data as $key => &$value) {
            $js = [];
            for ($i=0; $i < count($key_arr); $i++) {
                $value_name = $value[ $key_arr[$i] ] ?? '' ;
                if ($key_arr[$i] == 'img'){
                    $value_name = '';
                }
                $js = array_merge($js,[ $key_arr[$i] => $value_name]);
            }
            array_push($row, $js);
            unset($value);
        }
        return collect($row);
    }
}
