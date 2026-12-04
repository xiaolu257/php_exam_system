<template>
  <CustomTableManager :table-config="tableConfig">
    <template v-slot:leftTopOperationButton="{refreshTable}">
      <div style="margin-right: 10px">
        <CustomFormDialog :dialog-config="addExamDialogConfig">
          <template v-slot:footerButtons="{formData,closeDialog}">
            <el-button type="success" @click="admitExamByPassword(formData,closeDialog,refreshTable)">确认
            </el-button>
          </template>
        </CustomFormDialog>
      </div>
    </template>
    <template v-slot:operationButton="{row}">
      <el-button size="small" type="success" @click="startExamPaper(row.id)">考试</el-button>
    </template>
  </CustomTableManager>
</template>

<script lang="ts" setup>
import type {BaseTableConfig} from "@/components/public/table/tableTypes/tableTypes";
import {TextTableColumn} from "@/components/public/table/tableTypes/tableTypes";
import {TableCrudFactory} from "@/utils/tableCrudFactory";
import router from "@/router";
import CustomTableManager from "@/components/public/table/CustomTableManager.vue";
import {FormInputConfigFactory} from "@/utils/formInputConfig";
import {FormNumberInputConfigFactory} from "@/utils/formNumberInputConfig";
import CustomFormDialog from "@/components/public/dialog/CustomFormDialog.vue";
import type {CustomDialogConfig} from "@/components/public/form/formTypes";
import {addItem} from "@/api/utils/baseAPI";

const tableConfig: BaseTableConfig = {
  getOnePageData: TableCrudFactory.createGetOnePageData('exam-paper/getMyExam'),
  searchData: TableCrudFactory.createSearchOnePageData('exam-paper/getMyExam'),
  tableColumns: [
    new TextTableColumn(80, 'id', 'ID', true, true),
    new TextTableColumn(200, 'title', '试卷名称'),
    new TextTableColumn(250, 'description', '试卷说明', false, false),
    new TextTableColumn(90, 'duration', '考试时长'),
    new TextTableColumn(80, 'total_score', '总分'),
    new TextTableColumn(180, 'start_time', '开始时间'),
    new TextTableColumn(180, 'end_time', '结束时间'),
    new TextTableColumn(100, 'max_attempts', '最大次数'),
    new TextTableColumn(180, 'created_at', '创建时间', true, false),
    new TextTableColumn(180, 'updated_at', '更新时间', true, false)
  ]
};

const addExamDialogConfig: CustomDialogConfig = {
  buttonText: '新增',
  title: '新增考试',
  formConfig: [
    FormNumberInputConfigFactory.createEditableIntegerInput('exam_paper_id', '试卷ID', 'examPaperId'),
    FormInputConfigFactory.createEditableTextInput('admission_password', '准考密码', 'admissionPassword'),
  ],
}

const admitExamByPassword = (data: Record<string, any>, closeDialog: () => void, refreshTable: () => void) => {
  addItem('exam-paper/admit-exam-by-password', data, () => {
    closeDialog();
    refreshTable();
  })
}

const startExamPaper = (examPaperId: number) => {
  router.push(`/exam/${examPaperId}/before`)
}
</script>

<style scoped>
</style>
