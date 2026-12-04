<template>
  <BaseTableManager :add-dialog-config="addDialogConfig"
                    :table-column-edit-dialog-config="editDialogConfig"
                    :table-config="tableConfig">
    <template v-slot:operationButton="{row}">
      <el-button size="small" type="success" @click="previewExamPaper(row.id)">预览</el-button>
      <CustomFormDialog :dialog-config="dialogConfig">
        <template v-slot:footerButtons="{formData,closeDialog}">
          <el-button type="success" @click="changeExamPassword({id:row.id,...formData},closeDialog)">确认</el-button>
        </template>
      </CustomFormDialog>
      <ExamAdmissions :exam-paper-id="row.id"></ExamAdmissions>
    </template>
  </BaseTableManager>
</template>

<script lang="ts" setup>
import type {BaseTableConfig} from "@/components/public/table/tableTypes/tableTypes";
import {TextTableColumn} from "@/components/public/table/tableTypes/tableTypes";
import {FormInputConfigFactory} from "@/utils/formInputConfig";
import type {
  AddDialogConfig,
  CustomDialogConfig,
  TableColumnEditDialogConfig
} from "@/components/public/form/formTypes";
import {TableCrudFactory} from "@/utils/tableCrudFactory";
import {FormNumberInputConfigFactory} from "@/utils/formNumberInputConfig";
import {FormDatePickerConfigFactory} from "@/utils/formDatePickerConfig";
import {addItem, updateItem} from "@/api/utils/baseAPI";
import router from "@/router";
import BaseTableManager from "@/components/public/table/BaseTableManager.vue";
import {adminAccountRules} from "@/utils/formCheckRules";
import CustomFormDialog from "@/components/public/dialog/CustomFormDialog.vue";
import ExamAdmissions from "@/components/custom/ExamAdmissions.vue";


const ExamPaperCRUDStandardCRUD = TableCrudFactory.creatStandardCrud('exam-paper');
const addDialogConfig: AddDialogConfig = {
  title: '新增试卷',
  width: 600,
  formConfig: [
    FormInputConfigFactory.createEditableTextInput('title', '试卷名称', 'title'),
    FormInputConfigFactory.createEditableTextAreaInput('description', '试卷说明', 'description'),
    FormNumberInputConfigFactory.createEditableIntegerInput('duration', '考试时长(分钟)', 'duration'),
    FormNumberInputConfigFactory.createEditableIntegerInput('single_count', '单选题数量(2分/题)', 'single_count', 1),
    FormNumberInputConfigFactory.createEditableIntegerInput(
        'multiple_count', '多选题数量(4分/题)', 'multiple_count', 1),
    FormNumberInputConfigFactory.createEditableIntegerInput(
        'true_false_count', '判断题数量(1分/题)', 'true_false_count', 1),
    FormNumberInputConfigFactory.createEditableIntegerInput(
        'short_answer_count', '简答题数量(5分/题)', 'short_count', 1),
    FormDatePickerConfigFactory.createEditableDateTimeRangerPicker(
        'exam_time', '考试时间', '至',
        '开始时间', '结束时间'
    ),
    FormNumberInputConfigFactory.createEditableIntegerInput('max_attempts', '最大考试次数', 'max_attempts', 1)
  ],
  submitAction: (data: Record<string, any>, callback: () => void) => {
    const {exam_time, ...rest} = data;

    const payload = {
      ...rest,
      start_time: exam_time[0],
      end_time: exam_time[1],
    };

    addItem('exam-paper', payload, callback);
  }
};

const editDialogConfig: TableColumnEditDialogConfig = {
  title: '修改试卷',
  width: 600,
  formConfig: [
    FormInputConfigFactory.createReadOnlyTextInput('id', 'ID'),
    FormInputConfigFactory.createEditableTextInput('title', '试卷名称', 'title'),
    FormInputConfigFactory.createEditableTextAreaInput('description', '试卷说明', 'description'),
    FormNumberInputConfigFactory.createEditableIntegerInput('duration', '考试时长(分钟)', 'duration'),
    FormDatePickerConfigFactory.createEditableDateTimeRangerPicker(
        'exam_time', '考试时间', '至',
        '开始时间', '结束时间'
    ),
    FormNumberInputConfigFactory.createEditableIntegerInput('max_attempts', '最大考试次数', 'max_attempts', 1)
  ],
  afterMapRowToInitData: (filteredData: Record<string, any>, scopeRow: Record<string, any>) => {
    filteredData['exam_time'] = [scopeRow['start_time'], scopeRow['end_time']]
  },
  submitAction: ExamPaperCRUDStandardCRUD.updateItem
};
const dialogConfig: CustomDialogConfig = {
  buttonText: '准考密码',
  buttonSize: 'small',
  title: '修改准考密码',
  formConfig: [
    FormInputConfigFactory.createEditablePasswordInput(
        'newPassword', '新准考密码', 'newPassword', true, adminAccountRules.password),
    FormInputConfigFactory.createEditablePasswordInput(
        'confirmPassword', '确认准考密码', 'confirmPassword', true, adminAccountRules.password),
  ],
};
const tableConfig: BaseTableConfig = {
  operationWidth: 360,
  deleteRows: ExamPaperCRUDStandardCRUD.deleteRows,
  getOnePageData: TableCrudFactory.createGetOnePageData('exam-paper/getMyExamPapers'),
  searchData: TableCrudFactory.createSearchOnePageData('exam-paper/getMyExamPapers'),
  tableColumns: [
    new TextTableColumn(80, 'id', 'ID', true),
    new TextTableColumn(200, 'title', '试卷名称', false, true),
    new TextTableColumn(250, 'description', '试卷说明', false, true),
    new TextTableColumn(110, 'duration', '考试时长', true),
    new TextTableColumn(80, 'total_score', '总分', true),
    new TextTableColumn(180, 'start_time', '开始时间', true),
    new TextTableColumn(180, 'end_time', '结束时间', true),
    new TextTableColumn(110, 'max_attempts', '最大次数', true),
    new TextTableColumn(180, 'created_at', '创建时间', true, false),
    new TextTableColumn(180, 'updated_at', '更新时间', true, false)
  ]
};
const previewExamPaper = (examPaperId: number) => {
  router.push(`/exam/${examPaperId}/preview`)
}
const changeExamPassword = (data: Record<string, any>, callback: () => void) => {
  updateItem('exam-paper/change-exam-password', data, callback);
}
</script>

<style scoped>
</style>
