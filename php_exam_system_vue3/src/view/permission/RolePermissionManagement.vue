<template>
  <CustomTableManager
      :table-config="tableConfig"
  />
</template>

<script lang="ts" setup>
import {SelectTextColumn, TextTableColumn} from "@/components/public/table/tableTypes";
import {TableCrudFactory} from "@/utils/tableCrudFactory";
import {computed, onMounted, ref} from "vue";
import {myGet} from "@/api/utils/axios";
import CustomTableManager from "@/components/public/table/CustomTableManager.vue";

const menuCrud = TableCrudFactory.creatStandardCrud("role-permission");
const rolesSelector = ref();
const menuTreeSelector = ref();


const tableConfig = computed(() => ({
  getOnePageData: menuCrud.getOnePageData,
  searchData: menuCrud.searchOnePageData,
  tableColumns: [
    new TextTableColumn(80, "id", "ID", true, true, "left"),
    new TextTableColumn(100, "role_id", "角色ID", true, true),
    new SelectTextColumn(150, "role_code", "角色标识", [
      {
        label: 'student',
        value: 'student'
      }, {
        label: 'admin',
        value: 'admin'
      },
    ], true, true),
    new TextTableColumn(150, "role_description", "角色描述", true, true),
    new TextTableColumn(100, "permission_id", "权限ID", true, true),
    new TextTableColumn(200, "permission_code", "权限标识", true, true),
    new TextTableColumn(260, "permission_description", "权限描述", true, true),
    new TextTableColumn(200, "path", "接口路径", true, true),
    new SelectTextColumn(110, "method", "请求方式", [
      {
        label: 'GET',
        value: 'GET'
      }, {
        label: 'POST',
        value: 'POST'
      }, {
        label: 'PUT',
        value: 'PUT'
      }, {
        label: 'DELETE',
        value: 'DELETE'
      },

    ], true, true),
    new TextTableColumn(160, "created_at", "创建时间", true, false)
  ]
}));
onMounted(() => {
  myGet('role/selector').then((res) => {
    rolesSelector.value = res;
  });
  myGet('permission/selector').then((res) => {
    menuTreeSelector.value = res;
  });
})
</script>

<style scoped>
</style>