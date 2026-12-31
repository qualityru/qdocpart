#!pyprices/bin/python

# --------------------------------------------------------------

#Для MySQL
import mysql.connector
from mysql.connector import errorcode

#Системные
import sys
import json
import time
import re
from urllib.parse import parse_qs

#Для работы с файлами и директориями
import shutil
import os
os.environ['OPENBLAS_NUM_THREADS'] = '1' #Без этого не шли тестовые запросы по URL к самому себе на sweb
from os import listdir
from os.path import isfile, join

#Свои
import item_to_handle #Класс задания на обработку (один элемент массива заданий)
import docpart_imap #Класс работы с почтой
import file_receiver #Классы для получения файлов
import price_file_handler #Класс обработки одного файла из задания

# --------------------------------------------------------------
# Необходимо для корректной работы с Apache
print("Content-Type: text/html\n")
# --------------------------------------------------------------
#Объявляем переменные до объявления функций

post_data = {} #Сюда будут записаны POST-параметры
imap_status = None #Статус подключения к почте
list_to_handle = [] #Массив заданий
list_to_handle_incorrect = [] #Массив заданий, которые не прошли валидацию (тоже будет возвращен - можно будет посмотреть, что не так с кажды объектом)
list_to_handle_email = {} #Сгруппированный массив (словарь) для получения файлов с почты. Группируются по адресу отправителя

#Отдельный от объектов заданий, список для ошибок
errors_general_list = []

#ID запуска
launch_id = 0

# --------------------------------------------------------------

# DOCPART_* из app/.env*, используемые модулем pyprices (остальной конфиг не читаем)
_docpart_env_values = None
_docpart_env_authenticated = False

def _get_app_dir():
    # public_html/pyprices → ../app
    public_html_dir = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
    return os.path.join(os.path.dirname(public_html_dir), 'app')

def _unquote_env_value(value):
    if value == '':
        return ''
    first = value[0]
    last = value[-1]
    if (first == '"' and last == '"') or (first == "'" and last == "'"):
        return value[1:-1]
    return value

def _system_docpart_env_names():
    protected = set()
    for name, value in os.environ.items():
        if name.startswith('DOCPART_') and value != '':
            protected.add(name)
    return protected

def _read_app_env_from_files(files):
    for path in files:
        try:
            with open(path, 'r', encoding='utf-8') as env_file:
                for line in env_file:
                    line = line.strip()
                    if line == '' or line.startswith('#'):
                        continue
                    match = re.match(r'^APP_ENV=(.*)$', line)
                    if match is None:
                        continue
                    value = _unquote_env_value(match.group(1).strip())
                    if value != '':
                        return value
        except OSError:
            continue
    return None

def _env_files_for_bootstrap(app_dir):
    files = []
    base = os.path.join(app_dir, '.env')
    if os.path.isfile(base):
        files.append(base)
    local = os.path.join(app_dir, '.env.local')
    if os.path.isfile(local):
        files.append(local)
    app_env = _read_app_env_from_files(files) or 'dev'
    if app_env == 'local':
        return files
    env_specific = os.path.join(app_dir, '.env.' + app_env)
    if os.path.isfile(env_specific):
        files.append(env_specific)
    env_local = os.path.join(app_dir, '.env.' + app_env + '.local')
    if os.path.isfile(env_local):
        files.append(env_local)
    return files

def _merge_docpart_env_file(path, values, protected):
    try:
        with open(path, 'r', encoding='utf-8') as env_file:
            for line in env_file:
                line = line.strip()
                if line == '' or line.startswith('#'):
                    continue
                match = re.match(r'^(?:export[ \t]+)?(DOCPART_[A-Z0-9_]+)=(.*)$', line)
                if match is None:
                    continue
                name = match.group(1)
                if name in protected:
                    continue
                values[name] = _unquote_env_value(match.group(2).strip())
    except OSError:
        return

def _read_docpart_var_from_file(path, env_name, protected):
    """Последнее присваивание env_name в файле (без загрузки остальных переменных)."""
    found = None
    try:
        with open(path, 'r', encoding='utf-8') as env_file:
            for line in env_file:
                line = line.strip()
                if line == '' or line.startswith('#'):
                    continue
                match = re.match(r'^(?:export[ \t]+)?(DOCPART_[A-Z0-9_]+)=(.*)$', line)
                if match is None:
                    continue
                name = match.group(1)
                if name != env_name or name in protected:
                    continue
                found = _unquote_env_value(match.group(2).strip())
    except OSError:
        return None
    return found

def _read_single_docpart_env(env_name):
    """Одна переменная DOCPART_* из цепочки .env (для проверки ключа до полной загрузки конфига)."""
    if env_name in os.environ and os.environ.get(env_name, '') != '':
        return os.environ[env_name]
    app_dir = _get_app_dir()
    if not os.path.isdir(app_dir):
        return None
    protected = _system_docpart_env_names()
    result = None
    for path in _env_files_for_bootstrap(app_dir):
        value = _read_docpart_var_from_file(path, env_name, protected)
        if value is not None:
            result = value
    return result

def _load_docpart_env_values():
    global _docpart_env_values
    if not _docpart_env_authenticated:
        return {}
    if _docpart_env_values is not None:
        return _docpart_env_values
    app_dir = _get_app_dir()
    if not os.path.isdir(app_dir):
        _docpart_env_values = {}
        return _docpart_env_values
    values = {}
    protected = _system_docpart_env_names()
    for path in _env_files_for_bootstrap(app_dir):
        _merge_docpart_env_file(path, values, protected)
    for name, value in os.environ.items():
        if name.startswith('DOCPART_') and value != '':
            values[name] = value
    _docpart_env_values = values
    return _docpart_env_values

def get_docpart_env(env_name):
    if not _docpart_env_authenticated:
        exit_pyprices(False, "Could not read CMS config")
    try:
        return _load_docpart_env_values()[env_name]
    except KeyError:
        exit_pyprices(False, "Could not read CMS config")

# --------------------------------------------------------------

#Выход до проверки ключа: без загрузки полного ENV и без деталей конфигурации в ответе
def exit_pyprices_auth(message):
    print(json.dumps({'status': False, 'message': message}))
    exit()

#Общая функция выхода
def exit_pyprices(status, message, to_del_launch_folder = True):
    
    #Структура ответа
    answer = {
        'status':status, 
        'message':message,
        'imap_status':imap_status,
        'list_to_handle':list_to_handle,
        'list_to_handle_incorrect':list_to_handle_incorrect,
        'list_to_handle_email':list_to_handle_email,
        'errors_general_list':errors_general_list
        }
    
    #Ответ в JSON-строке
    answer_str = json.dumps(answer, default=vars)
    
    
    #Удаляем папку запуска tmp/launch_id
    if to_del_launch_folder:
        #Если папка существует
        if os.path.isdir('tmp/' + str(launch_id) ):
            shutil.rmtree('tmp/' + str(launch_id), ignore_errors=True)
    
    

    #Перед выходом записываем данные в учетную запись запуска и отключаемся от БД
    if 'db_link' in globals() or 'db_link' in locals():
        if db_link.is_connected():
            cursor = db_link.cursor()
            try:
                cursor.execute("UPDATE `shop_docpart_pyprices_launches` SET `time_end` = %s, `is_normal_exit` = %s, `answer` = %s, `normal_exit_status` = %s, `passed` = %s WHERE `id` = %s", ( int(time.time()), 1, answer_str, status, True, launch_id ) )
                #Коммитим тразакцию, чтобы UPDATE применился
                db_link.commit()
            except Exception as err:
                pass
            
            #Закрываем соединение с БД
            db_link.close()
    
    
    #Выходим
    print( answer_str )
    exit()

# --------------------------------------------------------------

#Функция инициализации массива заданий
def init_list_to_handle(post_data):
    
    #В POST-аргументах должен быть аргумент list_to_handle
    if "list_to_handle" not in post_data:
        exit_pyprices(False, "No list_to_handle in POST")
    
    
    #Аругумент list_to_handle есть в POST-запросе. После json.loads() он должен стать массивом
    try:
        list_to_handle_loaded = json.loads(post_data['list_to_handle'].value)
    except json.decoder.JSONDecodeError:
        exit_pyprices(False, "Failed to parse list_to_handle from the received string into a Python variable")
    
    
    #Распарсили строку list_to_handle в Python-переменную. Теперь создаем объекты item_to_handle и добавляем их в массив заданий. Цикл по распарсенному массиву. task на итерации цикла - это еще не проверенный объект
    prices_id_appended = [] #Список price_id уже добавленных заданий (чтобы исключить дублирующиеся объекты) 
    for task in list_to_handle_loaded:
        #Создаем объект item_to_handle
        item = item_to_handle.item_to_handle(task, db_link, imap_status)
        #Связываем этот объект задания с данным запуском pyprices
        try:
            cursor = db_link.cursor()
            cursor.execute( "UPDATE `shop_docpart_pyprices_tasks` SET `pyprices_launche_id` = %s WHERE `id` = %s", ( launch_id, item.client_task_id ) )
            db_link.commit()
        except Exception as err:
            exit_pyprices(False, str(err))
        #Если объект получился корректным, добавляем его в список на обработку. Если не корректный - добавляем в список некорректных объектов для возможности его возврата - чтобы можно было посмотреть, что не так.
        if item.validated and item.price_id not in prices_id_appended:
            #Сам объект добавляем на обработку
            list_to_handle.append(item)
            #price_id из объекта добавляем в список добавленных (для фильтра дублирующихся price_id)
            prices_id_appended.append(item.price_id)
        else:
            if item.validated:
                item.validation_messages.append('The object will not be processed because the list_to_handle already has an object with the same price_id already added for processing')
            list_to_handle_incorrect.append(item)
        

class _PypricesPostField(object):
    """Одно POST-поле (аналог поля cgi.FieldStorage: атрибут value)."""

    __slots__ = ('value',)

    def __init__(self, value):
        self.value = value


class _PypricesPostStorage(object):
    """Контейнер POST-полей: in / post_data['name'].value как у cgi.FieldStorage."""

    def __init__(self):
        self._fields = {}

    def __contains__(self, key):
        return key in self._fields

    def __getitem__(self, key):
        return self._fields[key]


def _read_post_fieldstorage():
    """
    Читает POST из CGI (stdin + CONTENT_*). Замена cgi.FieldStorage (удалён в Python 3.13+).
    Клиенты CMS шлют application/x-www-form-urlencoded (key, list_to_handle, …).
    """
    storage = _PypricesPostStorage()
    if os.environ.get('REQUEST_METHOD', 'GET').upper() != 'POST':
        return storage

    try:
        content_length = int(os.environ.get('CONTENT_LENGTH') or 0)
    except (TypeError, ValueError):
        content_length = 0

    body = sys.stdin.buffer.read(content_length) if content_length > 0 else b''

    content_type = os.environ.get('CONTENT_TYPE') or 'application/x-www-form-urlencoded'
    mime = content_type.split(';', 1)[0].strip().lower()
    if mime != 'application/x-www-form-urlencoded' and mime != '':
        return storage

    charset = 'utf-8'
    for part in content_type.split(';')[1:]:
        part = part.strip()
        if part.lower().startswith('charset='):
            charset = part.split('=', 1)[1].strip().strip('"\'')
            break

    try:
        text = body.decode(charset)
    except LookupError:
        text = body.decode('utf-8', errors='replace')

    parsed = parse_qs(text, keep_blank_values=True)
    for name, values in parsed.items():
        if values:
            storage._fields[name] = _PypricesPostField(values[0])
        else:
            storage._fields[name] = _PypricesPostField('')

    return storage

        
# --------------------------------------------------------------

# Получаем POST-запрос (post_data - содержит POST-параметры). Для обращения к параметру нужно: post_data['param'].value
post_data = _read_post_fieldstorage()

# --------------------------------------------------------------

# Первый делом проверяем ключ (до загрузки остальных параметров из .env.local)
if "key" not in post_data:
    exit_pyprices_auth("No key")

expected_key = _read_single_docpart_env('DOCPART_TECH_KEY')
if expected_key is None or expected_key == '':
    exit_pyprices_auth("Could not read CMS config")

if post_data['key'].value != expected_key:
    exit_pyprices_auth("Incorrect key")

_docpart_env_authenticated = True

# --------------------------------------------------------------

#Инициализация рабочих параметров (настройки подключения к БД, подключение к своей почте)

work_params = {
    #Подключение к БД
    'db_host': get_docpart_env('DOCPART_DB_HOST'),
    'db_user': get_docpart_env('DOCPART_DB_USER'),
    'db_password': get_docpart_env('DOCPART_DB_PASSWORD'),
    'db_name': get_docpart_env('DOCPART_DB_NAME'),
    'db_port': get_docpart_env('DOCPART_DB_PORT'),
    #Почта для прайс-листов (IMAP)
    'prices_email_server': get_docpart_env('DOCPART_PRICES_EMAIL_SERVER'),
    'prices_email_encryption': get_docpart_env('DOCPART_PRICES_EMAIL_ENCRYPTION'),
    'prices_email_port': get_docpart_env('DOCPART_PRICES_EMAIL_PORT'),
    'prices_email_username': get_docpart_env('DOCPART_PRICES_EMAIL_USERNAME'),
    'prices_email_password': get_docpart_env('DOCPART_PRICES_EMAIL_PASSWORD'),
}


# --------------------------------------------------------------
#Подключаемся к БД. Если нет подключения к БД - сразу выходим, т.к. прайсы нужно импортировать в БД. Если нет подключения, то, не сможем импортировать.
try:
    db_port = 3306 if work_params['db_port'] == '' else int(work_params['db_port'])
    db_link = mysql.connector.connect(
        user=work_params['db_user'],
        password=work_params['db_password'],
        host=work_params['db_host'],
        port=db_port,
        database=work_params['db_name'],
    )
except mysql.connector.Error as err:
    exit_pyprices(False, str(err))

# --------------------------------------------------------------

#Если это был просто запрос на тестирование подключения к БД - выходим
if "just_test_db" in post_data:
    exit_pyprices(True, 'Database connection available')

# --------------------------------------------------------------

#К БД подключились. Добавляем запись в таблицу запусков и получаем ID запуска
#SQL-запрос
cursor = db_link.cursor()
try:
    #В учетную запись запуска записываем полученный объект со списком заданий в том, виде, как он пришел в POST
    posted_list_to_handle = ''
    if 'list_to_handle' in post_data:
        posted_list_to_handle = post_data['list_to_handle'].value
    
    #Добавляем учетную запись запуска
    cursor.execute( "INSERT INTO `shop_docpart_pyprices_launches` (`time_start`, `list_to_handle`, `pid`, `passed`) VALUES (%s, %s, %s, %s)", ( int(time.time()), posted_list_to_handle, os.getpid(), False ) )
    
    #Коммитим тразакцию, чтобы ID запуска зафиксировался
    db_link.commit()
    
    #Получаем ID запуска
    launch_id = cursor.lastrowid
    if not launch_id:
        raise Exception('launch_id not defined')
    
except Exception as err:
    exit_pyprices(False, str(err))

# --------------------------------------------------------------

#Проверка подключения к почте. Статус подключения пишем в флаг. Если подключения нет, то, работать продолжаем, НО, на этапе валидации POST-параметров отбросим задания по обновлению с почты (с записью в лог)

#Создаем объект класса docpart_imap для работы с почтой
imap_client = docpart_imap.docpart_imap(work_params['prices_email_server'], work_params['prices_email_encryption'], work_params['prices_email_port'], work_params['prices_email_username'], work_params['prices_email_password'])

#Получаем статус подключения к почте
imap_status = imap_client.get_imap_status()

# --------------------------------------------------------------
#Инициализация переменных

#Инициализация массива заданий. Передаем объект с POST-аргументами
init_list_to_handle(post_data)

if len(list_to_handle) == 0:
    exit_pyprices(False, "There are no any correct tasks to handle")

# --------------------------------------------------------------

#Папка tmp - постоянная и она не должна удаляться никогда
#Пересоздаем папку для текущего запуска модуля tmp/<launch_id>

#Если tmp нет, создаем tmp
if not os.path.isdir('tmp'):
    os.mkdir('tmp')
    
#Если tmp не оказалось
if not os.path.isdir('tmp'):
    exit_pyprices(False, "There was no tmp folder, and it was not possible to create it. Check the rights settings in the price list module")

#На всякий случай проверяем наличие папки tmp/<launch_id>
if os.path.isdir('tmp/' + str(launch_id) ):
    #Выходим. По непонятной причине произошло Duplicated launch_id, т.е. папка с именем launch_id уже есть. Такого быть не должно. В функцию exit_pyprices() передаем to_del_launch_folder = False, т.е. при выходе из модуля, папку не удаляем, чтобы выяснить, что в ней и как она там оказалась
    exit_pyprices(False, 'Duplicated launch_id', to_del_launch_folder = False)

#Создаем tmp/<launch_id>
os.mkdir('tmp/' + str(launch_id) )

#В итоге проверяем наличие рабочей папки для текущего запуска
if not os.path.isdir('tmp/' + str(launch_id) ):
    exit_pyprices(False, 'Failed to create folder tmp/launch_id ('+ str(launch_id) +')')

# --------------------------------------------------------------

# Дошли до цикла получения файлов

for task in list_to_handle:
    
    if task.source == "local_path":
        #Создаем объект получателя файла
        with file_receiver.file_receiver_local_path(task, launch_id) as receiver:
            #Получем файл
            try:
                receiver.get_file()
            except Exception as err:
                #При получении файла произошла какая-то ошибка. Текст из err добавляем в список error_messages данного задания
                task.error_messages.append( str(err) )
    if task.source == "ftp":

        #Создаем объект получателя файла
        with file_receiver.file_receiver_ftp(task, launch_id) as receiver:
            #Получем файл(ы)
            try:
                receiver.get_file()
            except Exception as err:
                #При получении файла(ов) произошла какая-то ошибка. Текст из err добавляем в список error_messages данного задания
                task.error_messages.append( str(err) )

    if task.source == "url":
        
        #Создаем объект получателя файла
        with file_receiver.file_receiver_url(task, launch_id) as receiver:
            #Получаем файл
            try:
                receiver.get_file()
            except Exception as err:
                task.error_messages.append( "An error occurred while trying to get a file from a URL: " + str(err) )
            
    if task.source == "email":
        #Если способ получения файла - email, то добавляем этот объект задания в сгруппированный массив
        #Если в сгруппированном массиве еще нет группы (списка) с таким адресом отправителя - создаем
        if task.email_price_sender not in list_to_handle_email:
            list_to_handle_email[task.email_price_sender] = []
        #Добавляем объект задания в группу
        list_to_handle_email[task.email_price_sender].append(task)

# --------------------------------------------------------------
#Здесь пойдет цикл по сгруппированному массиву list_to_handle_email для получения файлов из почты
if len(list_to_handle_email) > 0:
    #Цикл по сгруппированному массиву для получения файлов с E-mail
    email_errors = {}
    for email_price_sender, email_tasks in list_to_handle_email.items():
        email_sender_result = imap_client.get_messages_by_sender(email_price_sender) #Пытаемся получить непрочитанные сообщения для текущего адреса
        if email_sender_result['error']:
            email_errors[email_price_sender] = email_tasks #Если ошибка получения писем, то добавляем в массив, для определения писем из всех непрочитанных писем
        else:
        	#Если нет ошибки, сразу можем обработать сообщения для текущего адреса
    		#Создаем объект получателя файлов по E-mail. Он является тоже наследником file_receiver, но, учитывая специфику работы с почтой (по блок-схеме), работает по-другому в отличие от local_path, url и ftp. Т.е. почтовый класс работает одновременно с несколькими заданиями. Передавать email_price_sender нет необходимости, т.к. элементы email_tasks его содержат и у них он одинаковый
            with file_receiver.file_receiver_email(email_tasks, email_sender_result['messages'], imap_client, launch_id) as receiver:			
                try:
                    receiver.get_files_for_tasks() #Другой метод, не get_file()
                except Exception as err:
                    errors_general_list.append( "При получении файлов с E-mail от " + str(email_price_sender) + " произошла ошибка: " + str(err) )
            #task.error_messages.append( "При попытке получить файл по URL произошла ошибка: " + str(err) )
    if len(email_errors) > 0:
        # Этот блок кода не был еще отлажен, так как ошибка перестала ловиться, но думаю должна сработать правильно, но навсякий случай запишем адреса в файл, для дальнейшей отладки.
        messages_from = {}
        for email_price_sender in email_errors:
            messages_from[email_price_sender] = [] #Создаем пустые масивы для сортировки писем по адресами
        unseen_messages = imap_client.get_unseen_messages()
        if unseen_messages['error']:
            errors_general_list.append("Ошибка получения непрочитанных писем")
        else:
            for message in unseen_messages['messages']:
                if message['from_'] in messages_from:
                    messages_from[message['from_']].append(message) #Сортируем письма по адресам
            for email_price_sender in email_errors:
                with file_receiver.file_receiver_email(email_errors[email_price_sender], messages_from[email_price_sender], imap_client, launch_id) as receiver:
                    try:
                        receiver.get_files_for_tasks() #Другой метод, не get_file()
                    except Exception as err:
                        errors_general_list.append( "При получении файлов с E-mail от " + str(email_price_sender) + " произошла ошибка: " + str(err) )
# --------------------------------------------------------------

#Здесь будет цикл по массиву list_to_handle для обработки полученных по каждому заданию файлов

#TODO. Цикл обработки заданий - импорт файлов в БД
#Цикл снова по списку заданий
for task in list_to_handle:
    
    #Получаем список файлов в директории задачи
    task_path = 'tmp/' + str(launch_id) + '/' + str(task.price_id)
    files_list = [f for f in listdir(task_path) if isfile(join(task_path, f))]
    
    #Если список файлов для данного задания пуст
    if len(files_list) == 0:
        task.error_messages.append('After all processing, the list of files for this task is empty. We do not do anything')
        continue
    
    
    
    #Перед началом обработки файлов, очищаем старые записи по данному price_id
    if task.clear_old_records:
        
        #SQL-запрос на очистку по price_id
        cursor = db_link.cursor()
        try:
            cursor.execute( "DELETE FROM `shop_docpart_prices_data` WHERE `price_id` = %s", (task.price_id, ) )
        except Exception as err:
            continue
            #print( str(err) ) #Здесь можно записать лог (если произошла ошибка выполнения запроса)
    
    
    
    task_records_handled = 0 #Количество обработанных строк из всех файлов данного задания
    #Цикл по кадому файлу в tmp/launch_id/<price_id>
    for file in files_list:
        #Здесь нужно передать файл в функцию (или метод) обработки
        with price_file_handler.PriceFileHandler(task, file, db_link, launch_id) as file_handler:
            try:
                file_handler.handle_file()
            except Exception as err:
                task.other_messages.append( str(err) )
            #Добавляем количество обработанных строк из данного файла
            task_records_handled = task_records_handled + file_handler.file_records_handled
    
    
    
    #Здесь нужно закоммитить изменения в БД по данному заданию (коммитим очистку старых записей и добавление новых)
    if task_records_handled > 0:
        try:
            #Фиксируем время обновления данного прайс-листа
            cursor = db_link.cursor()
        
            cursor.execute("UPDATE `shop_docpart_prices` SET `last_updated` = %s WHERE `id` = %s", ( int(time.time()), task.price_id ))
            
            #Коммитим тразакцию (позиции прайс-листа и время обновления)
            db_link.commit()
            
            #Эта информация может потребоваться контроллеру
            task.records_handled = task_records_handled
            task.last_updated = time.time()
            
        except Exception as err:
            #Откатываем транзакцию
            db_link.rollback()
            task.records_handled = 0
            task.last_updated = 0
            task.error_messages.append('An error occurred in the transaction commit block. Changes are not written to the database')
    else:
        #Для данного price_id не загружено (не обработано) ни одной строки - откатываем транзакцию
        db_link.rollback()
    

# --------------------------------------------------------------
#Модуль отработал корректно
exit_pyprices(True, 'The module worked correctly')