import type {SelectOption} from "@/utils/formSelectConfig";

export class CommonConstants {
    static readonly requestMethodOptions: SelectOption[] = [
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
    ]
}
