<template>
  <BaseTableManager
      :add-dialog-config="addDialogConfig"
      :table-column-edit-dialog-config="editDialogConfig"
      :table-config="tableConfig"
  />
</template>

<script lang="ts" setup>
import {ImageTableColumn, SelectTextColumn, TextTableColumn} from "@/components/public/table/tableTypes/tableTypes";
import {FormInputConfigFactory} from "@/utils/formInputConfig";
import {TableCrudFactory} from "@/utils/tableCrudFactory";
import {computed, onMounted, ref} from "vue";
import BaseTableManager from "@/components/public/table/BaseTableManager.vue";
import {AvatarBaseURL, AvatarThumbBaseURL} from "@/utils/global";
import {FormSelectConfigFactory} from "@/utils/formSelectConfig";
import type {AddDialogConfig} from "@/components/public/form/formTypes";
import {myGet} from "@/api/utils/axios";

const menuCrud = TableCrudFactory.creatStandardCrud("user");

const rolesSelector = ref();
const userStatusSelector = [
  {
    label: '禁用',
    value: 0
  },
  {
    label: '正常',
    value: 1
  }
];
const addDialogConfig = computed<AddDialogConfig>(() => ({
  title: "新建用户",
  formConfig: [
    FormInputConfigFactory.createEditableTextInput("username", "账号", 'username'),
    FormInputConfigFactory.createEditablePasswordInput("password", "密码", 'password'),
    FormInputConfigFactory.createEditableTextInput("nickname", "昵称", 'nickname'),
    FormSelectConfigFactory.createCommonSingleSelect("role_id", "角色", rolesSelector.value, "请选择对应的角色"),
  ],
  submitAction: menuCrud.addItem
}))
const editDialogConfig = computed(() => ({
  title: "修改用户",
  formConfig: [
    FormInputConfigFactory.createReadOnlyTextInput("id", "ID"),
    FormSelectConfigFactory.createCommonSingleSelect("status", "状态", userStatusSelector, "status"),
  ],
  submitAction: menuCrud.updateItem
}));

const tableConfig = computed(() => ({
  getOnePageData: menuCrud.getOnePageData,
  searchData: menuCrud.searchOnePageData,
  tableColumns: [
    new TextTableColumn(80, "id", "ID", true, true, "left"),
    new TextTableColumn(200, "username", "账号", true, true),
    new TextTableColumn(200, "nickname", "昵称", true, true),
    new ImageTableColumn(
        100, 'avatar_url', '头像', (url: string) => {
          return `${AvatarBaseURL}${url}`;
        },
        (url: string) => {
          return `${AvatarThumbBaseURL}${url}`;
        }
    ),
    new SelectTextColumn(200, "status", "状态", userStatusSelector, true, true),
    new TextTableColumn(200, "role_code", "角色标识", true, true),
    new TextTableColumn(200, "role_description", "角色描述", true, true),
    new TextTableColumn(180, "created_at", "创建时间", true, false),
    new TextTableColumn(180, "updated_at", "更新时间", true, false)
  ]
}));
onMounted(() => {
  myGet('role/selector').then((res) => {
    rolesSelector.value = res;
  });
})
</script>

<style scoped>
</style>