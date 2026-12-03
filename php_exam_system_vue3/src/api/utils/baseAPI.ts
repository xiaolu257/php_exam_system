import {ElMessageBox} from "element-plus";
import MyMessage from "@/utils/myMessage";
import {myDel, myGet, myPost, myPut} from "@/api/utils/axios";
import {h} from "vue";

export type PageCallback = (
    data: any[],
    lastPage: number,
    total: number
) => void

function getOnePageItem(currentPage: number,
                        orderBy: string,
                        orderDirection: string,
                        callback: PageCallback,
                        url: string,
                        otherGetData: Record<string, any>) {
    myGet(url, {page: currentPage, orderBy: orderBy, orderDirection: orderDirection, ...otherGetData})
        .then((res) => {
            const {data = [], last_page = 0, total = 0} = res;
            callback(data, last_page, total);
        })
}

function searchItem(searchField: string,
                    searchValue: string,
                    page: number,
                    orderBy: string,
                    orderDirection: string,
                    callback: PageCallback,
                    url: string,
                    otherGetData: Record<string, any>) {
    myGet(url, {searchField, searchValue, page, orderBy, orderDirection, ...otherGetData})
        .then((res) => {
            const {data = [], last_page = 0, total = 0} = res;
            callback(data, last_page, total);
        })
}

function addItem(url: string, data: Record<string, any>, onSuccess: () => void = () => {}) {
    myPost(url, data).then(({msg = 'addItem操作成功'}) => {
        MyMessage.success(msg);
        onSuccess();
    })
}

function updateItem(url: string, data: Record<string, any>, onSuccess: () => void = () => {}) {
    myPut(url, data).then(({msg = 'updateItem操作成功'}) => {
        MyMessage.success(msg);
        onSuccess();
    })
}

function deleteItemRows(
    ids: number[],
    deleteSuccess: () => void,
    url: string
) {
    const message = h('div', [
        '数据被删除后可能无法恢复，请谨慎操作',
        h('br'),
        `确认删除选中的 ${ids.length} 条数据吗？`,
        h('br'),
        `IDs: [${ids.join(', ')}]`
    ])

    ElMessageBox.confirm(message, 'Warning', {confirmButtonText: '确认', cancelButtonText: '取消', type: 'warning',})
        .then(() => {
            myDel(url, {ids}).then(({msg}) => {
                MyMessage.success(msg);
                deleteSuccess();
            });
        })
        .catch(() => {
            MyMessage.info('取消删除');
        });
}

function batchAction(
    batchActionName: string,
    ids: number[],
    batchActionSuccess: () => void,
    url: string,
    otherPostData: Record<string, any>,
    method: 'POST' | 'DELETE',
    idsParamName: string,
) {
    if (ids.length === 0) {
        MyMessage.warning('请先选择要批量操作的对象！');
        return;
    }

    const message = h('div', [
        `确认${batchActionName}选中的 ${ids.length} 条数据吗？`,
        h('br'),
        `IDs: [${ids.join(', ')}]`
    ]);

    ElMessageBox.confirm(message, 'Warning', {
        confirmButtonText: '确认',
        cancelButtonText: '取消',
        type: 'warning',
    })
        .then(() => {
            const postData = {
                ...otherPostData,
                [idsParamName]: ids,
            };

            if (method === 'DELETE') {
                myDel(url, postData).then(({msg}) => {
                    MyMessage.success(msg);
                    batchActionSuccess();
                });
            } else {
                myPost(url, postData).then(({msg}) => {
                    MyMessage.success(msg);
                    batchActionSuccess();
                });
            }
        })
        .catch(() => {
            MyMessage.info('取消操作');
        });
}

export {getOnePageItem, searchItem, addItem, updateItem, deleteItemRows, batchAction};