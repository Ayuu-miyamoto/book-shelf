<?php

return [

    /*
    |--------------------------------------------------------------------------
    | バリデーション言語行
    |--------------------------------------------------------------------------
    |
    | バリデーションクラスが使用するエラーメッセージです。
    | :attribute は下部の attributes で定義した項目名に置き換わります。
    |
    */

    'accepted' => ':attributeを承認してください。',
    'accepted_if' => ':otherが:valueの場合は、:attributeを承認してください。',
    'active_url' => ':attributeは有効なURLを入力してください。',
    'after' => ':attributeは:dateより後の日付を入力してください。',
    'after_or_equal' => ':attributeは:date以降の日付を入力してください。',
    'alpha' => ':attributeは文字のみで入力してください。',
    'alpha_dash' => ':attributeは文字、数字、ハイフン、アンダースコアのみで入力してください。',
    'alpha_num' => ':attributeは文字と数字のみで入力してください。',
    'array' => ':attributeは配列で指定してください。',
    'ascii' => ':attributeは半角英数字と記号のみで入力してください。',
    'before' => ':attributeは:dateより前の日付を入力してください。',
    'before_or_equal' => ':attributeは:date以前の日付を入力してください。',
    'between' => [
        'array' => ':attributeは:min個から:max個の間で指定してください。',
        'file' => ':attributeは:min KBから:max KBの間にしてください。',
        'numeric' => ':attributeは:minから:maxの間で入力してください。',
        'string' => ':attributeは:min文字から:max文字の間で入力してください。',
    ],
    'boolean' => ':attributeはtrueかfalseで指定してください。',
    'can' => ':attributeに許可されていない値が含まれています。',
    'confirmed' => ':attributeが一致しません。',
    'current_password' => 'パスワードが正しくありません。',
    'date' => ':attributeは正しい日付を入力してください。',
    'date_equals' => ':attributeは:dateと同じ日付を入力してください。',
    'date_format' => ':attributeは:format形式で入力してください。',
    'decimal' => ':attributeは小数点以下:decimal桁で入力してください。',
    'declined' => ':attributeは拒否してください。',
    'declined_if' => ':otherが:valueの場合は、:attributeを拒否してください。',
    'different' => ':attributeと:otherには異なる値を指定してください。',
    'digits' => ':attributeは:digits桁で入力してください。',
    'digits_between' => ':attributeは:min桁から:max桁の間で入力してください。',
    'dimensions' => ':attributeの画像サイズが正しくありません。',
    'distinct' => ':attributeに重複した値があります。',
    'doesnt_end_with' => ':attributeの末尾には次の値を使用できません: :values',
    'doesnt_start_with' => ':attributeの先頭には次の値を使用できません: :values',
    'email' => ':attributeはメール形式で入力してください。',
    'ends_with' => ':attributeの末尾は次のいずれかにしてください: :values',
    'enum' => '選択された:attributeは正しくありません。',
    'exists' => '選択された:attributeは正しくありません。',
    'extensions' => ':attributeの拡張子は次のいずれかにしてください: :values',
    'file' => ':attributeはファイルを指定してください。',
    'filled' => ':attributeに値を入力してください。',
    'gt' => [
        'array' => ':attributeは:value個より多く指定してください。',
        'file' => ':attributeは:value KBより大きくしてください。',
        'numeric' => ':attributeは:valueより大きい値を入力してください。',
        'string' => ':attributeは:value文字より多く入力してください。',
    ],
    'gte' => [
        'array' => ':attributeは:value個以上指定してください。',
        'file' => ':attributeは:value KB以上にしてください。',
        'numeric' => ':attributeは:value以上の値を入力してください。',
        'string' => ':attributeは:value文字以上で入力してください。',
    ],
    'hex_color' => ':attributeは正しい16進数カラーコードを入力してください。',
    'image' => ':attributeは画像を指定してください。',
    'in' => '選択された:attributeは正しくありません。',
    'in_array' => ':attributeは:otherに存在する値を指定してください。',
    'integer' => ':attributeは整数で入力してください。',
    'ip' => ':attributeは正しいIPアドレスを入力してください。',
    'ipv4' => ':attributeは正しいIPv4アドレスを入力してください。',
    'ipv6' => ':attributeは正しいIPv6アドレスを入力してください。',
    'json' => ':attributeは正しいJSON文字列を入力してください。',
    'lowercase' => ':attributeは小文字で入力してください。',
    'lt' => [
        'array' => ':attributeは:value個より少なく指定してください。',
        'file' => ':attributeは:value KBより小さくしてください。',
        'numeric' => ':attributeは:valueより小さい値を入力してください。',
        'string' => ':attributeは:value文字より少なく入力してください。',
    ],
    'lte' => [
        'array' => ':attributeは:value個以下で指定してください。',
        'file' => ':attributeは:value KB以下にしてください。',
        'numeric' => ':attributeは:value以下の値を入力してください。',
        'string' => ':attributeは:value文字以内で入力してください。',
    ],
    'mac_address' => ':attributeは正しいMACアドレスを入力してください。',
    'max' => [
        'array' => ':attributeは:max個以下で指定してください。',
        'file' => ':attributeは:max KB以下にしてください。',
        'numeric' => ':attributeは:max以下の値を入力してください。',
        'string' => ':attributeは:max文字以内で入力してください。',
    ],
    'max_digits' => ':attributeは:max桁以下で入力してください。',
    'mimes' => ':attributeは次の形式のファイルを指定してください: :values',
    'mimetypes' => ':attributeは次の形式のファイルを指定してください: :values',
    'min' => [
        'array' => ':attributeは:min個以上指定してください。',
        'file' => ':attributeは:min KB以上にしてください。',
        'numeric' => ':attributeは:min以上の値を入力してください。',
        'string' => ':attributeは:min文字以上で入力してください。',
    ],
    'min_digits' => ':attributeは:min桁以上で入力してください。',
    'missing' => ':attributeは指定できません。',
    'missing_if' => ':otherが:valueの場合、:attributeは指定できません。',
    'missing_unless' => ':otherが:value以外の場合、:attributeは指定できません。',
    'missing_with' => ':valuesを指定する場合、:attributeは指定できません。',
    'missing_with_all' => ':valuesをすべて指定する場合、:attributeは指定できません。',
    'multiple_of' => ':attributeは:valueの倍数を入力してください。',
    'not_in' => '選択された:attributeは正しくありません。',
    'not_regex' => ':attributeの形式が正しくありません。',
    'numeric' => ':attributeは数値で入力してください。',
    'password' => [
        'letters' => ':attributeには文字を1文字以上含めてください。',
        'mixed' => ':attributeには大文字と小文字をそれぞれ1文字以上含めてください。',
        'numbers' => ':attributeには数字を1文字以上含めてください。',
        'symbols' => ':attributeには記号を1文字以上含めてください。',
        'uncompromised' => 'この:attributeは情報漏えいで流出しています。別の:attributeを指定してください。',
    ],
    'present' => ':attributeの項目が必要です。',
    'present_if' => ':otherが:valueの場合は、:attributeの項目が必要です。',
    'present_unless' => ':otherが:value以外の場合は、:attributeの項目が必要です。',
    'present_with' => ':valuesを指定する場合は、:attributeの項目が必要です。',
    'present_with_all' => ':valuesをすべて指定する場合は、:attributeの項目が必要です。',
    'prohibited' => ':attributeは入力できません。',
    'prohibited_if' => ':otherが:valueの場合、:attributeは入力できません。',
    'prohibited_unless' => ':otherが:valuesに含まれない場合、:attributeは入力できません。',
    'prohibits' => ':attributeを入力する場合、:otherは入力できません。',
    'regex' => ':attributeの形式が正しくありません。',
    'required' => ':attributeを入力してください。',
    'required_array_keys' => ':attributeには次のキーを含めてください: :values',
    'required_if' => ':otherが:valueの場合は、:attributeを入力してください。',
    'required_if_accepted' => ':otherを承認する場合は、:attributeを入力してください。',
    'required_unless' => ':otherが:valuesに含まれない場合は、:attributeを入力してください。',
    'required_with' => ':valuesを指定する場合は、:attributeを入力してください。',
    'required_with_all' => ':valuesをすべて指定する場合は、:attributeを入力してください。',
    'required_without' => ':valuesを指定しない場合は、:attributeを入力してください。',
    'required_without_all' => ':valuesをいずれも指定しない場合は、:attributeを入力してください。',
    'same' => ':attributeと:otherが一致しません。',
    'size' => [
        'array' => ':attributeは:size個指定してください。',
        'file' => ':attributeは:size KBにしてください。',
        'numeric' => ':attributeは:sizeを入力してください。',
        'string' => ':attributeは:size文字で入力してください。',
    ],
    'starts_with' => ':attributeの先頭は次のいずれかにしてください: :values',
    'string' => ':attributeは文字列で入力してください。',
    'timezone' => ':attributeは正しいタイムゾーンを指定してください。',
    'unique' => 'この:attributeはすでに登録されています。',
    'uploaded' => ':attributeのアップロードに失敗しました。',
    'uppercase' => ':attributeは大文字で入力してください。',
    'url' => ':attributeは正しいURL形式で入力してください。',
    'ulid' => ':attributeは正しいULIDを入力してください。',
    'uuid' => ':attributeは正しいUUIDを入力してください。',

    /*
    |--------------------------------------------------------------------------
    | カスタムバリデーション言語行
    |--------------------------------------------------------------------------
    |
    | 「項目名.ルール名」の組み合わせごとに、個別のメッセージを指定できます。
    |
    */

    'custom' => [
        'attribute-name' => [
            'rule-name' => 'custom-message',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | 項目名
    |--------------------------------------------------------------------------
    |
    | :attribute を画面のラベルに合わせた日本語に置き換えます。
    |
    */

    'attributes' => [
        'name' => 'お名前',
        'email' => 'メールアドレス',
        'password' => 'パスワード',
        'password_confirmation' => 'パスワード確認',
        'title' => 'タイトル',
        'author' => '著者',
        'isbn' => 'ISBN-13',
        'published_date' => '出版日',
        'description' => '説明',
        'image_url' => '画像URL',
        'genres' => 'ジャンル',
        'rating' => '評価',
        'comment' => 'コメント',
    ],

];
