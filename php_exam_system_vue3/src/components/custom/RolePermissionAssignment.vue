<template>
  <el-button size="small" type="success"
             :icon="Setting"
             @click="openDialog">
    权限分配
  </el-button>
  <el-dialog v-model="dialogVisible" @close="onDialogClose" width="70%" align-center
             append-to-body center destroy-on-close :show-close="false">
    <template #header="{close}">
      <el-row align="middle" justify="center">
        <el-text style="margin-left: 45%;font-size: 20px;">权限分配</el-text>
        <el-button style="margin-left: auto" round size="default" type="danger" :icon="Close" @click="close">
          关闭
        </el-button>
      </el-row>
    </template>
    <el-row align="middle" justify="center">
      <el-row
          :gutter="16"
          style="width: 98%;border: 1px solid #dbeafe; border-radius: 12px; padding: 16px"
      >
        <el-col :span="24" style="margin-bottom: 10px">
          <el-tag
              style="font-size: 16px"
              size="large"
              type="primary"
          >
            角色标识：{{ `${roleCode}（${roleDescription}）` ?? '-' }}
          </el-tag>
        </el-col>
      </el-row>
      <CustomTableManager :table-config="tableConfig">
        <template v-slot:leftTopOperationButton="{refreshTable,isSearch}">
          <el-radio-group v-model="assignStatus" :disabled="isSearch" @change="refreshTable" style="margin-right: 10px">
            <el-radio-button label="已分配权限" value="assigned"/>
            <el-radio-button label="未分配权限" value="unassigned"/>
          </el-radio-group>
        </template>
        <template v-slot:operationButton="{row,refreshTable}">
          <el-button v-if="assignStatus=='assigned'" size="small" type="danger"
                     @click="deleteRolePermission([row.id],refreshTable)">
            取消授权
          </el-button>
          <el-button v-else size="small" type="success"
                     @click="addRolePermission([row.id],refreshTable)">
            授权
          </el-button>
        </template>
        <template v-slot:batchActionButton="{selectedRows,refreshTable}">
          <el-button v-if="assignStatus=='assigned'" type="danger"
                     @click="deleteRolePermission(selectedRows,refreshTable)">
            批量取消授权
          </el-button>
          <el-button v-else type="success"
                     @click="addRolePermission(selectedRows,refreshTable)">
            批量授权
          </el-button>
        </template>
      </CustomTableManager>
    </el-row>
  </el-dialog>
</template>

<script lang="ts" setup>
import {ref} from 'vue';
import {
  type CustomTableConfig,
  SelectTextColumn,
  TextTableColumn
} from "@/components/public/table/tableTypes/tableTypes";
import CustomTableManager from "@/components/public/table/CustomTableManager.vue";
import {TableCrudFactory} from "@/utils/tableCrudFactory";
import {Close, Setting} from "@element-plus/icons-vue";
import {CommonConstants} from "@/components/public/table/tableTypes/commonConstants";

const props = defineProps<{
  roleId: number,
  roleCode: string,
  roleDescription: string,
  onDialogClose?: () => void,
}>()
const onDialogClose = () => {
  props.onDialogClose?.()
}
// 定义控制 dialog 显示与隐藏的响应式变量
const dialogVisible = ref(false);

// 打开 dialog 的方法
const openDialog = () => {
  assignStatus.value = "assigned";//
  dialogVisible.value = true;
};

const assignStatus = ref<'assigned' | 'unassigned'>('assigned');
// 关闭 dialog 的方法
const getRequestParams = () => ({
  role_id: props.roleId,
  assign_status: assignStatus.value
});
const tableConfig: CustomTableConfig = {
  getOnePageData: TableCrudFactory.createGetOnePageData(
      'role-permission/getRolePermissionsByRole', getRequestParams),
  searchData: TableCrudFactory.createSearchOnePageData(
      'role-permission/getRolePermissionsByRole', getRequestParams),
  tableHeight: 500,
  operationWidth: 100,
  tableColumns: [
    new TextTableColumn(80, "id", "ID", true, true, "left"),
    new TextTableColumn(300, "code", "权限标识", true, true),
    new TextTableColumn(300, "description", "描述", true, true),
    new TextTableColumn(300, "path", "接口", true, true),
    new SelectTextColumn(120, "method", "请求方式", CommonConstants.requestMethodOptions, true),
  ]
};
const deleteRolePermission = TableCrudFactory.creatBatchAction(
    'role-permission',
    '批量“取消授权”',
    {role_id: props.roleId},
    'DELETE',
    'permission_ids'
);
const addRolePermission = TableCrudFactory.creatBatchAction(
    'role-permission',
    '批量“授权”',
    {role_id: props.roleId},
    'POST',
    'permission_ids'
);
</script>

