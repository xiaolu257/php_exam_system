<template>
  <el-form ref="formRef" :model="formData" :style="{ width: width + 'px' }" class="form"
           inline-message>
    <template v-for="(item) in formConfig">
      <el-form-item :label="item.label" :label-width="labelWidth" :prop="item.name">
        <template v-if="item instanceof FormInputConfig">
          <BaseInputComponent :formData="formData" :item="item"/>
        </template>
        <template v-else-if="item instanceof FormSelectConfig">
          <BaseSelectComponent :formData="formData" :config="item"/>
        </template>
        <template v-else-if="item instanceof FormUploadConfig">
          <BaseUploadComponent :formData="formData" :item="item"/>
        </template>
        <template v-else-if="item instanceof FormNumberInputConfig">
          <BaseNumberInputComponent :formData="formData" :item="item"/>
        </template>
        <template v-else-if="item instanceof FormDatePickerConfig">
          <BaseDatePickerComponent :formData="formData" :item="item"/>
        </template>
      </el-form-item>
    </template>
    <el-row style="margin-top: 10px;" justify="center" align="middle">
      <!--      <el-button v-if="initData" type="success" @click="onReset">重置</el-button>-->
      <slot name="footerButtons" :formData="formData" :resetForm="onReset" :updateInitData="updateInitData"></slot>
      <el-button v-if="!hideClearButton" type="danger" @click="onReset">清空</el-button>
    </el-row>
  </el-form>
</template>


<script lang="ts" setup>
import {dayjs, ElForm} from 'element-plus';
import {reactive, ref} from 'vue';
import {AbstractFormConfigItem, FormInputConfig, OptionsListInputConfig,} from "@/utils/formInputConfig";

import {AssociateSelectConfig, FormSelectConfig,} from "@/utils/formSelectConfig";
import {FormUploadConfig} from "@/utils/formUploadConfig";
import {FormNumberInputConfig, IntegerInputConfig} from "@/utils/formNumberInputConfig";
import {DateTimeRangePickerConfig, FormDatePickerConfig} from "@/utils/formDatePickerConfig";
import BaseDatePickerComponent from "@/components/public/form/child-component/BaseDatePickerComponent.vue";
import BaseNumberInputComponent from "@/components/public/form/child-component/BaseNumberInputComponent.vue";
import BaseUploadComponent from "@/components/public/form/child-component/BaseUploadComponent.vue";
import BaseSelectComponent from "@/components/public/form/child-component/BaseSelectComponent.vue";
import BaseInputComponent from "@/components/public/form/child-component/BaseInputComponent.vue";

interface Props {
  formConfig: AbstractFormConfigItem[];//表单配置项，决定有什么输入
  width?: number;//表单的宽度
  initData?: Record<string, any>;//表单的初始化数据，一般用于编辑类表单
  hideClearButton?: boolean;
}

const props = defineProps<Props>();
const width = props.width ?? 280;
const initData = props.initData ? Object.assign({}, props.initData) : null;
// const labelWidth = props.width ?? 100;
const labelWidth = 100;
const hideClearButton = props.hideClearButton ?? false;
const createFormData = () => {
  if (initData) {
    // 编辑场景，填入 initData
    return structuredClone(initData);
  } else {
    // 新增场景，填入默认值
    return props.formConfig.reduce((acc: Record<string, any>, item: AbstractFormConfigItem) => {
      if (item instanceof FormInputConfig) {
        if (item instanceof OptionsListInputConfig) {
          acc[item.name] = [];
        } else {
          acc[item.name] = '';
        }
      } else if (item instanceof FormSelectConfig) {
        if (item instanceof AssociateSelectConfig) {
          if (item.multiple) {
            acc[item.name] = [];
          } else {
            acc[item.name] = '';
          }
        }
      } else if (item instanceof FormNumberInputConfig) {
        if (item instanceof IntegerInputConfig) {
          acc[item.name] = item.min;
        } else {
          acc[item.name] = 0;
        }
      } else if (item instanceof FormDatePickerConfig) {
        if (item instanceof DateTimeRangePickerConfig) {
          const start = dayjs().format("YYYY-MM-DD HH:mm:ss");
          const end = dayjs().add(24, "hour").format("YYYY-MM-DD HH:mm:ss");
          acc[item.name] = [start, end];
        } else {
          acc[item.name] = dayjs().format("YYYY-MM-DD HH:mm:ss");
        }
      } else if (item instanceof FormUploadConfig) {
        acc[item.name] = null;
      }
      return acc;
    }, {} as Record<string, any>);
  }
}

// 创建响应式 formData 对象（深拷贝 initData 避免直接修改全局状态）
const formData = reactive<Record<string, any>>(createFormData());
// 表单引用
const formRef = ref<InstanceType<typeof ElForm> | null>(null);
const onReset = () => {
  if (initData) {
    Object.keys(formData).forEach((key) => {
      formData[key] = structuredClone(initData[key]);
    });
  } else {
    formRef.value?.resetFields();
  }
};
const updateInitData = () => {
  if (initData) {
    Object.keys(formData).forEach((key) => {
      initData[key] = structuredClone(formData[key]);
    })
  }
}
</script>

<style scoped>
.form {
  width: 90%;
  padding: 25px;
}
</style>
