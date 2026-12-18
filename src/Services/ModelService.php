<?php


namespace lz\admin\Services;


use lz\admin\Models\ModelModel;
use lz\admin\Traits\ResTrait;

class ModelService
{

    use ResTrait;

    /**
     * 刷新缓存
     * @param $id
     * @return bool
     */
    public static function refreshCache($id = null)
    {
        $key = CacheKeyService::SYS_MODEL;
        $query = ModelModel::query();
        $query->select([
            'id',
            'title',
            'choose_type',
            'table_config',
            'cols_config',
            'search_config',
            'form_config',
            'toolbar_config',
            'tool_config',
            'info_config',
        ]);
        if (!empty($id)) {
            $query->where('id', $id);
            $datum = $query->first();
            if ($datum === null) {
                //模型已不存在，清除残留缓存
                RedisService::hdel($key, $id);
                return true;
            }
            RedisService::hset($key, $id, $datum->toArray());
        } else {
            RedisService::del($key);
            $data = $query->get()->toArray();
            foreach ($data as $datum) {
                RedisService::hset($key, $datum['id'], $datum);
            }
        }
        return true;
    }

    /**
     * 删除缓存
     * @param $id
     * @return bool
     */
    public static function deleteCache($id)
    {
        $key = CacheKeyService::SYS_MODEL;
        RedisService::hdel($key, $id);
        return true;
    }

    /**
     * 获取缓存
     * @param $id
     * @return mixed
     */
    public static function getModelById($id)
    {
        $key = CacheKeyService::SYS_MODEL;
        $model = RedisService::hget($key, $id);
        if ($model !== null) {
            return $model;
        }
        if ($id === null || $id === '') {
            return null;
        }
        //缓存未命中时回源（仅当模型存在时才刷新，避免为无效 ID 写入空缓存）
        if (!ModelModel::query()->where('id', $id)->exists()) {
            return null;
        }
        self::refreshCache($id);
        return RedisService::hget($key, $id);
    }

    /**
     * 获取模型表单
     * @param $id
     * @param array $data
     * @return array
     */
    public static function getModelForm($id, $data = [])
    {
        $model = self::getModelById($id);
        if (empty($model) || !is_array($model)) {
            return [];
        }
        $data = is_array($data) ? $data : [];
        $form = [];
        $formConfig = isset($model['form_config']) && is_array($model['form_config']) ? $model['form_config'] : [];
        foreach ($formConfig as $item) {
            if (!is_array($item)) {
                continue;
            }
            if (($item['ban_edit'] ?? '') == 1) {
                continue;
            }
            $field = $item['field'] ?? '';
            if ($field === '') {
                continue;
            }
            $value = isset($data[$field]) ? $data[$field] : null;
            $option = [];
            if (!empty($item['option'])) {
                $option = StaticDataService::getData('model-form-option-' . $item['option'], function () use ($item) {
                    return OptionService::getOptionById($item['option']);
                });
            }
            if (!empty($item['table'])) {
                $inputName = $item['table'] . "[{$field}]";
            } else {
                $inputName = $field;
            }
            $form[] = FormService::formRender(
                $item['category'] ?? '',
                $item['title'] ?? '',
                $inputName,
                true,
                $value,
                $item['required'] ?? '',
                $item['type'] ?? '',
                false,
                $option,
                $item['custom_class'] ?? '',
                $item['ban_edit'] ?? ''
            );
        }
        return $form;
    }


}
