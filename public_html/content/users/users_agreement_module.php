<?php
defined('_ASTEXE_') or die('No access');
//Скрипт модуля для принятия Пользовательского соглашения
?>

<style id="users-agreement-styles">
    .users-agreement {
        padding: 0 15px;
        border: 1px solid #ddd;
        background: #f7f7f7;
        margin: 20px 0;
    }
    .users-agreement table { border-collapse: collapse; }
    .users-agreement td { vertical-align: middle; }
    .users-agreement .ua-check {
        width: 25px;
        height: 25px;
        cursor: pointer;
    }
    .users-agreement .ua-label {
        line-height: 1.2em;
        padding: 15px 5px;
        cursor: pointer;
    }
    .users-agreement .ua-label a { text-decoration: underline; }

    /* Компактный вариант, когда .small — родитель блока */
    .small .users-agreement { margin: 8px 0; padding: 0 8px; display: inline-block; }
    .small .users-agreement .ua-check {
        width: 16px;
        height: 16px;
    }
    .small .users-agreement .ua-label {
        font-size: 12px;
        padding: 6px 4px;
        line-height: 1.15em;
    }
</style>

<div class="users-agreement">
    <table>
        <tr>
            <td><input class="ua-check" type="checkbox" name="users_agreement" onchange="on_agreement_changed(this);"/></td>
            <td class="ua-label"><label>Я принимаю условия <a target="_blank" href="/polzovatelskoe-soglashenie">Пользовательского соглашения</a></label></td>
        </tr>
        <tr>
            <td><input class="ua-check" type="checkbox" name="users_agreement_2" onchange="on_agreement_changed(this);"/></td>
            <td class="ua-label"><label>Я даю свое <a target="_blank" href="/soglasie-na-poluchenie-informacionnyx-rassylok">Согласие на получение информационных рассылок</a></label></td>
        </tr>
        <tr>
            <td><input class="ua-check" type="checkbox" name="users_agreement_3" onchange="on_agreement_changed(this);"/></td>
            <td class="ua-label"><label>Я даю свое <a target="_blank" href="/soglasie-na-obrabotku-personalnyx-dannyx">Согласие на обработку и хранение персональных данных</a></label></td>
        </tr>
    </table>
</div>

<script>
if (!window.__usersAgreementInited) {
    window.__usersAgreementInited = true;

    (function () {
        function writeCookie(name, value) {
            document.cookie = name + '=' + value + '; path=/';
        }

        // Изменение любого чекбокса: синхронизируем все чекбоксы
        // с тем же name на странице и пишем cookie.
        window.on_agreement_changed = function (checkbox) {
            var name = checkbox.name;
            var checked = checkbox.checked;

            var all = document.querySelectorAll('input[name="' + name + '"]');
            for (var i = 0; i < all.length; i++) {
                if (all[i].checked !== checked) all[i].checked = checked;
            }

            writeCookie(name, checked ? 'yes' : 'no');
        };

        // По очереди проверяет все блоки .users-agreement на странице.
        window.check_user_agreement = function () {
            var scopes = document.querySelectorAll('.users-agreement');
            for (var i = 0; i < scopes.length; i++) {
                var scope = scopes[i];

                var box1 = scope.querySelector('input[name="users_agreement"]');
                var box2 = scope.querySelector('input[name="users_agreement_2"]');
                var box3 = scope.querySelector('input[name="users_agreement_3"]');

                if (!box1 || !box1.checked) {
                    alert("Для продолжения необходимо принять Пользовательское соглашение");
                    return false;
                }
                if (!box2 || !box2.checked) {
                    alert("Для продолжения необходимо дать Согласие на получение информационных рассылок");
                    return false;
                }
                if (!box3 || !box3.checked) {
                    alert("Для продолжения необходимо дать Согласие на обработку персональных данных");
                    return false;
                }
            }
            return true;
        };

        // Сброс галочек и cookie при загрузке — для всех блоков
        window.ua_init = function () {
            var boxes = document.querySelectorAll('.users-agreement input[type="checkbox"]');
            for (var i = 0; i < boxes.length; i++) {
                boxes[i].checked = false;
                writeCookie(boxes[i].name, 'no');
            }
        };

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', ua_init);
        } else {
            ua_init();
        }
    })();
}
</script>