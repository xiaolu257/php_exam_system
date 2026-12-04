import {
    addItem,
    batchAction,
    deleteItemRows,
    getOnePageItem,
    type PageCallback,
    searchItem,
    updateItem
} from "@/api/utils/baseAPI";
import type {
    BatchActionFunction,
    DeleteRowsFunction,
    GetOnePageDataFunction,
    SearchOnePageDataFunction
} from "@/components/public/table/tableTypes/tableTypes";

type FormSubmitFunction = (data: Record<string, any>, onSuccess: () => void) => void

type OtherRequestData = Record<string, any> | (() => Record<string, any>)

export class TableCrudFactory {
    // 创建可读可写的文本输入框
    static createGetOnePageData(url: string, otherRequestData: OtherRequestData = {}): GetOnePageDataFunction {
        return (currentPage: number,
                orderKey: string,
                orderDirection: string,
                callback: PageCallback,
        ) => {
            const params = typeof otherRequestData === 'function'
                ? otherRequestData()
                : otherRequestData;
            getOnePageItem(currentPage, orderKey, orderDirection, callback, url, params);
        }
    }

    static createSearchOnePageData(url: string, otherRequestData: OtherRequestData = {}): SearchOnePageDataFunction {
        return (key: string,
                value: string,
                page: number,
                orderKey: string,
                orderDirection: string,
                callback: PageCallback,
        ) => {
            const params = typeof otherRequestData === 'function'
                ? otherRequestData()
                : otherRequestData;
            searchItem(key, value, page, orderKey, orderDirection, callback, url, params);
        }
    }

    static creatDeleteRows(url: string): DeleteRowsFunction {
        return (selectedRows: number[], deleteRowsSuccess: () => void) => {
            deleteItemRows(selectedRows, deleteRowsSuccess, url)
        }
    }

    static creatBatchAction(url: string, batchActionName: string = '批量操作',
                            otherRequestData: OtherRequestData = {},
                            method: 'POST' | 'DELETE' = "POST",
                            idsParamName: string = 'ids'): BatchActionFunction {
        return (selectedRows: number[], batchActionSuccess: () => void) => {
            const params = typeof otherRequestData === 'function'
                ? otherRequestData()
                : otherRequestData;
            batchAction(batchActionName, selectedRows, batchActionSuccess, url, params, method, idsParamName)
        }
    }

    static creatAddItem(url: string): FormSubmitFunction {
        return (data: Record<string, any>, onSuccess: () => void) => {
            addItem(url, data, onSuccess);
        }
    }

    static creatUpdateItem(url: string): FormSubmitFunction {
        return (data: Record<string, any>, onSuccess: () => void) => {
            updateItem(url, data, onSuccess);
        }
    }

    static creatStandardCrud(url: string) {
        return {
            addItem: TableCrudFactory.creatAddItem(url),
            updateItem: TableCrudFactory.creatUpdateItem(url),
            getOnePageData: TableCrudFactory.createGetOnePageData(url),
            searchOnePageData: TableCrudFactory.createSearchOnePageData(url),
            deleteRows: TableCrudFactory.creatDeleteRows(url),
        }
    }
}
