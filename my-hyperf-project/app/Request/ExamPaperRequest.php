<?php

declare(strict_types=1);

namespace App\Request;

use App\Request\CustomerRules\SingleAnswerRule;
use Hyperf\Validation\Request\FormRequest;


class ExamPaperRequest extends FormRequest
{
    public const SCENE_GET_ONE_PAGE = 'getOnePage';
    public const SCENE_ADD = 'add';
    public const SCENE_UPDATE = 'update';
    public const SCENE_DELETE = 'delete';
    public const SCENE_SUBMIT_EXAM_PAPER = 'submitExamPaper';

    public const SCENE_GET_EXAM_ADMISSION = 'getExamAdmission';

    public const SCENE_GET_USERS_WITHOUT_EXAM_ADMISSION = 'getUsersWithoutExamAdmission';
    public const SCENE_CHANGE_EXAM_ADMISSION = 'changeExamAdmission';
    public const SCENE_ONLY_ID = 'onlyId';
    public const SCENE_GET_MY_EXAM_PAPERS = 'getMyExamPapers';
    public const SCENE_CHANGE_PASSWORD = 'changePassword';
    public const SCENE_ADMIT_EXAM_BY_PASSWORD = 'admitExamByPassword';


    public function authorize(): bool
    {
        return true;
    }

    protected array $scenes = [
        self::SCENE_GET_ONE_PAGE       => [
            'page'           => 'required|integer|gt:0',
            'orderBy'        => 'string|in:id,content,created_at',
            'orderDirection' => 'string|in:asc,desc',
            'searchField'    => 'string|in:id,content,options',
            'searchValue'    => 'required_with:searchField|string|max:100',
        ],
        self::SCENE_GET_MY_EXAM_PAPERS => [
            'page'           => 'required|integer|gt:0',
            'orderBy'        => 'string|in:id,duration,total_score,start_time,end_time,max_attempts,created_at,updated_at',
            'orderDirection' => 'string|in:asc,desc',
            'searchField'    => 'string|in:id,title,description,duration,total_score,start_time,end_time,max_attempts',
            'searchValue'    => 'required_with:searchField|string|max:100',
        ],

        self::SCENE_GET_EXAM_ADMISSION               => [
            'id'             => 'required|integer|gt:0',
            'page'           => 'required|integer|gt:0',
            'orderBy'        => 'string|in:id,user_id,created_at',
            'orderDirection' => 'string|in:asc,desc',
            'searchField'    => 'string|in:id,user_id,username,nickname,admission_method,status',
            'searchValue'    => 'required_with:searchField|string|max:100',
        ],
        self::SCENE_GET_USERS_WITHOUT_EXAM_ADMISSION => [
            'id'             => 'required|integer|gt:0',
            'page'           => 'required|integer|gt:0',
            'orderBy'        => 'string|in:id,created_at',
            'orderDirection' => 'string|in:asc,desc',
            'searchField'    => 'string|in:id,username,nickname',
            'searchValue'    => 'required_with:searchField|string|max:100',
        ],
        self::SCENE_CHANGE_EXAM_ADMISSION            => [
            'id'    => 'required|integer|gt:0',
            'ids'   => 'required|array',
            'ids.*' => 'integer:strict|gt:0',
        ],
        self::SCENE_ONLY_ID                          => [
            'id' => 'required|integer|gt:0',
        ],
        self::SCENE_ADD                              => [
            'title'              => 'required|string|max:255',
            'description'        => 'filled|string|max:500',
            'duration'           => 'required|integer:strict|gt:0',
            'single_count'       => 'required|integer:strict|gt:0',
            'multiple_count'     => 'required|integer:strict|gt:0',
            'true_false_count'   => 'required|integer:strict|gt:0',
            'short_answer_count' => 'required|integer:strict|gt:0',
            'start_time'         => 'required|date_format:Y-m-d H:i:s',
            'end_time'           => 'required|date_format:Y-m-d H:i:s',
            'max_attempts'       => 'integer:strict|gt:0',
        ],

        self::SCENE_UPDATE => [
            'id'           => 'required|integer:strict|gt:0',
            'title'        => 'filled|string|max:255',
            'description'  => 'filled|string|max:500',
            'duration'     => 'integer:strict|gt:0',
            'start_time'   => 'date_format:Y-m-d H:i:s',
            'end_time'     => 'date_format:Y-m-d H:i:s',
            'max_attempts' => 'integer:strict|gt:0',
        ],

        self::SCENE_DELETE                 => [
            'ids'   => 'required|array',
            'ids.*' => 'integer:strict|gt:0',
        ],
        self::SCENE_SUBMIT_EXAM_PAPER      => [
            'answers.single_questions'                => 'present|array',
            'answers.single_questions.*.id'           => 'required|integer:strict|gt:0',
            //single_questions.*.answer,  ""为未作答
            'answers.multiple_questions'              => 'present|array',
            'answers.multiple_questions.*.id'         => 'required|integer:strict|gt:0',
            'answers.multiple_questions.*.answer'     => 'present|array',
            //[]为未作答
            'answers.multiple_questions.*.answer.*'   => 'filled|regex:/^[A-J]$/',
            'answers.true_false_questions'            => 'present|array',
            'answers.true_false_questions.*.id'       => 'required|integer:strict|gt:0',
            'answers.true_false_questions.*.answer'   => 'required|integer:strict|in:-1,0,1',
            //-1为未作答
            'answers.short_answer_questions'          => 'present|array',
            'answers.short_answer_questions.*.id'     => 'required|integer:strict|gt:0',
            'answers.short_answer_questions.*.answer' => 'present|string|max:1000',
            //""为未作答
        ],
        self::SCENE_CHANGE_PASSWORD        => [
            'id'              => 'required|integer:strict|gt:0',
            'newPassword'     => 'required|string|min:6|max:20',
            'confirmPassword' => 'required|string|min:6|max:20|same:newPassword',
        ],
        self::SCENE_ADMIT_EXAM_BY_PASSWORD => [
            'exam_paper_id'      => 'required|integer:strict|gt:0',
            'admission_password' => 'required|string|min:6|max:20',
        ],
    ];

    public function rules(): array
    {
        if ($this->getScene() === self::SCENE_SUBMIT_EXAM_PAPER) {
            return [
                'answers.single_questions.*.answer' => [
                    'present',
                    'string',
                    function ($attribute, $value, $fail) {
                        if ($value === '') {
                            return;
                        }

                        if (!preg_match('/^[A-J]$/', $value)) {
                            $fail('单选答案必须是 ""或A-J');
                        }
                    },
                ],
            ];

        }
        return [

        ];
    }

    public function attributes(): array
    {
        return [
            'page'           => '页码',
            'orderBy'        => '排序字段',
            'orderDirection' => '排序方向',
            'searchField'    => '搜索字段',
            'searchValue'    => '搜索值',
            'content'        => '题目',
            'options'        => '选项',
            'options.*'      => '选项内容',
            'correct_answer' => '正确答案',
            'ids'            => 'ID列表',
            'ids.*'          => 'ID列表的每一项ID',
        ];
    }

    public function messages(): array
    {
        return [
            'content.filled'          => ':attribute 不能为空',
            'options.*.filled'        => ':attribute 不能为空',
            'correct_answer.index_in' => ':attribute 必须存在于 :field 中',
            'correct_answer.regex'    => ':attribute 必须是 A 到 J 之间的字母',
            'correct_answer.filled'   => ':attribute 不能为空',
        ];
    }
}
