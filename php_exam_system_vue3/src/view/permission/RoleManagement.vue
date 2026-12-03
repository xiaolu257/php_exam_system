<template>
  <BaseTableManager
      :add-dialog-config="addDialogConfig"
      :table-column-edit-dialog-config="editDialogConfig"
      :table-config="tableConfig"
  >
    <template v-slot:operationButton="{row,refreshTable}">
      <RolePermissionAssignment :roleId="row.id" :roleCode="row.code"
                                :roleDescription="row.description"
                                :on-dialog-close="refreshTable"></RolePermissionAssignment>
    </template>
  </BaseTableManager>
</template>

<script lang="ts" setup>
import {type BaseTableConfig, TextTableColumn} from "@/components/public/table/tableTypes";
import {FormInputConfigFactory} from "@/utils/formInputConfig";
import {TableCrudFactory} from "@/utils/tableCrudFactory";
import {computed} from "vue";
import BaseTableManager from "@/components/public/table/BaseTableManager.vue";
import type {AddDialogConfig} from "@/components/public/form/formTypes";
import RolePermissionAssignment from "@/components/custom/RolePermissionAssignment.vue";

const menuCrud = TableCrudFactory.creatStandardCrud("role");
const addDialogConfig = computed<AddDialogConfig>(() => ({
  title: "新增角色",
  formConfig: [
    FormInputConfigFactory.createEditableTextInput("code", "角色标识", "code"),
    FormInputConfigFactory.createEditableTextInput("description", "描述", "description"),
  ],
  submitAction: menuCrud.addItem
}));
const editDialogConfig = computed(() => ({
  title: "修改角色",
  formConfig: [
    FormInputConfigFactory.createReadOnlyTextInput("id", "ID"),
    FormInputConfigFactory.createEditableTextInput("code", "角色标识", "name"),
    FormInputConfigFactory.createEditableTextInput("description", "描述", "description"),
  ],
  submitAction: menuCrud.updateItem
}));

const tableConfig = computed<BaseTableConfig>(() => ({
  deleteRows: menuCrud.deleteRows,
  getOnePageData: menuCrud.getOnePageData,
  searchData: menuCrud.searchOnePageData,
  operationWidth: 300,
  tableColumns: [
    new TextTableColumn(80, "id", "ID", true, true, "left"),
    new TextTableColumn(200, "code", "角色标识", true, true),
    new TextTableColumn(300, "description", "描述", true, true),
    new TextTableColumn(180, "created_at", "创建时间", true, false),
    new TextTableColumn(180, "updated_at", "更新时间", true, false)
  ]
}));
</script>

<style scoped>
</style>