#Определение класса товарной позиции из прайс-листа
"""
Валидацию значений колонок пока не делаем. Возможно она совсем не нужна. Так даже будет быстрее обрабатываться.
Т.е. в БД могут быть записаны некорректные значения из файла. А потом все-равно при проценке они не будут показываться. Но, при желании, админ сможет посмотреть, что загрузилось в БД
"""

# --------------------------------------------------------------
# --------------------------------------------------------------

from price_parser import Price
import re


class PriceRecord:

    #Для инициализации передается словарь (dict) со значениеми, непосредственно полученными из файла прайс-листа
    """
    Лучше передавать именно словарь record, т.к. его проще будет сформировать, исходя из массива возможных колонок и их фактических настроек для данного прайс-листа. Если номер колонки указан в настройках задания, то, читаем содержимое и записываем в словарь
    """
    
    #Все поля, которые могут быть прочитаны из файла
    price_fields = ['manufacturer', 'article', 'name', 'exist', 'price', 'time_to_exe', 'storage', 'min_order', 'used', 'images', 'certificate', 'dop_1', 'dop_2', 'dop_3', 'dop_4', 'dop_5']
    
    # --------------------------------------------------------------
    
    # Вспомогательный метод для безопасного strip
    @staticmethod
    def safe_strip(value):
        """Безопасное удаление пробелов в начале и конце строки"""
        if value is None:
            return ''
        if not isinstance(value, str):
            try:
                value = str(value)
            except:
                return ''
        return value.strip()
    
    # --------------------------------------------------------------
    
    #Конструктор
    def __init__(self, record, default_values=None):
        
        #Значения позиции по-умолчанию
        self.manufacturer = ""
        self.article = ""
        self.article_show = ""
        self.name = ""
        self.exist = 0
        self.price = 0
        self.time_to_exe = 0
        self.storage = ""
        self.min_order = 0
        self.used = ""
        self.images = ""
        self.certificate = ""
        self.dop_1 = ""
        self.dop_2 = ""
        self.dop_3 = ""
        self.dop_4 = ""
        self.dop_5 = ""

        # Сохраняем значения по умолчанию
        if default_values is None:
            default_values = {}
        self.default_values = default_values
        
        #Исходная инициализация значений полей (прямо из файла). Если в record нет какого-то поля, то, его значение останется по-умолчанию
        for key, value in record.items():
            #Инициализируем значение
            setattr(self, key, value)
        
        
        #Значения из файла могут быть некорректными, например, цена с руб и т.д. Поэтому тут нужно привести значения к технически корректному виду, например 2.500,54 руб к 2500.54
        #Все колонки, какие были в файле - получены. Далее делаем валидацию своих полей (на техническую корректность)
        
        #БЕЗ ОБРАБОТОК
        #Производитель
        #self.manufacturer = ""
        #Наименование
        #self.name = ""
        #Склад
        #self.storage = ""
        #self.manufacturer = self.manufacturer.strip().upper()
        
        # --------------------------------------------------------------
        # ПРОИЗВОДИТЕЛЬ
        # --------------------------------------------------------------
        manufacturer_value = self.safe_strip(self.manufacturer)
        if manufacturer_value == '':
            self.manufacturer = self.safe_strip(self.default_values.get('manufacturer_def', ''))
        else:
            self.manufacturer = manufacturer_value
        self.manufacturer = self.manufacturer.upper()
        
        # --------------------------------------------------------------
        # АРТИКУЛ
        # --------------------------------------------------------------
        """
        Варианты с артикулами.
        1. Обычная строка с буквами и цифрами.
        2. Строка, которая представляет число int или float, в том числе с ведущими нулями:
        - если эта строка взята из Excel-файла, значение приходит float и имеет вид 123.0 (если изначально было 123)
        - если в начале строки были ведущие нули, например 00123, то, необходимо их сохранить
        """
        
        # Применяем значение по умолчанию для артикула, если поле пустое
        article_value = self.safe_strip(self.article)
        if article_value == '':
            self.article = self.safe_strip(self.default_values.get('article_def', ''))
            article_buf_str = self.safe_strip(self.article)
        else:
            article_buf_str = article_value
            
        #Запомнили исходное значение артикула
        article_buf = article_buf_str
        
        # ============================================
        # Если это строка с .0 в конце - убираем .0 - такое бывает когда excel неправильно сохраняет строку в которой только цифры, он приводит ее к float с .0 на конце
        if article_buf_str.endswith('.0'):
            article_buf_str = article_buf_str[:-2]  # Убираем последние 2 символа (.0)
            # Пробуем преобразовать в int если это число
            try:
                article_buf = int(article_buf_str)
                article_buf_str = str(article_buf)  # Обновляем строку
            except ValueError:
                article_buf = article_buf_str
        else:
            # Если это float - преобразуем в int
            if isinstance(article_buf, float) and article_buf.is_integer():
                article_buf = int(article_buf)
                article_buf_str = str(article_buf)
        # ============================================
        
        try:
             # Попробуем распарсить как число (заменяем запятую на точку для локалей)
            val = float(article_buf_str.replace(',', '.'))
            
            # Сохраняем исходное отображение (как пришло) для показа
            self.article_show = article_buf_str
            
            # Для поискового артикула — сформируем только цифры (и буквы, если это не чистое число)
            if val == int(val):
                # Нет дробной части — используем целую часть
                article_digits = str(int(val))
            else:
                # Есть дробная часть — возьмём все цифры из исходной строки (сохранит завершающие нули, если они были в исходной строке)
                article_digits = re.sub('[^0-9]+', '', article_buf_str)

            #self.article_show = self.article
            #self.article = re.sub('[^a-zA-Z0-9а-яА-Я]+', '', str(self.article) )
            
            #Если в исходном артикуле были ведущие нули, то, их нужно вернуть
            #for i in range(0, len(article_buf)):
            #    if article_buf[i] == '0':
            #        self.article = '0' + self.article
            #        self.article_show = '0' + self.article_show
            #    else:
            #        break
                  
            # Восстановление ведущих нулей, если они были в исходной строке (например "00123" или "00123.45")
            leading_zeros = 0
            for ch in article_buf_str:
                if ch == '0':
                    leading_zeros += 1
                else:
                    break
            if leading_zeros:
                article_digits = ('0' * leading_zeros) + article_digits

            # Сохраняем поисковый артикул (только цифры/буквы)
            self.article = re.sub('[^a-zA-Z0-9а-яА-Я]+', '', article_digits)
            
        except Exception:
            #Не приводится, значит - можно просто привести к строке
            self.article_show = article_buf_str
            self.article = re.sub('[^a-zA-Z0-9а-яА-Я]+', '', article_buf_str)
        
        
        #Артикул для показа оставляем "как есть"
        #self.article_show = self.article
        #Артикул для поиска оставляем только буквы и цифры
        #self.article = re.sub('[^a-zA-Z0-9а-яА-Я]+', '', str(self.article) )
        
        # --------------------------------------------------------------
        # НАИМЕНОВАНИЕ
        # --------------------------------------------------------------
        name_value = self.safe_strip(self.name)
        if name_value == '':
            self.name = self.safe_strip(self.default_values.get('name_def', ''))
        else:
            self.name = name_value
        
        self.name = re.sub(r';', ' - ', str(self.name) )
        self.name = re.sub(r'"', '', str(self.name) )
        self.name = re.sub(r"'", '', str(self.name) )
        self.name = re.sub(r"#", '', str(self.name) )
        self.name = re.sub(r"\\", '/', str(self.name) )
        self.name = re.sub(r"\n", '', str(self.name) )
        self.name = re.sub(r"\r", '', str(self.name) )
        self.name = re.sub(r"\t", '', str(self.name) )
        
        if len(self.name) > 255:
            self.name = self.name[:252] + "..."

        # --------------------------------------------------------------
        # КОЛИЧЕСТВО
        # --------------------------------------------------------------
        exist_value = self.safe_strip(self.exist)
        if exist_value == '':
            try:
                exist_default = self.safe_strip(self.default_values.get('exist_def', '0'))
                self.exist = int(float(exist_default))
            except:
                self.exist = 0
        else:
            try:
                exist_value = re.sub('[^0-9,.]+', '', exist_value)
                self.exist = int(float(exist_value.split('-')[0]))
            except Exception:
                self.exist = 0
        
        # --------------------------------------------------------------
        # ЦЕНА
        # --------------------------------------------------------------
        price_value = self.safe_strip(self.price)
        if price_value == '':
            try:
                price_default = self.safe_strip(self.default_values.get('price_def', '0'))
                self.price = Price.fromstring(price_default).amount
            except:
                self.price = 0
        else:
            try:
                self.price = Price.fromstring(price_value).amount
            except:
                self.price = 0

        # --------------------------------------------------------------
        # СРОК ДОСТАВКИ
        # --------------------------------------------------------------
        time_value = self.safe_strip(self.time_to_exe)
        if time_value == '':
            try:
                time_default = self.safe_strip(self.default_values.get('time_to_exe_def', '0'))
                self.time_to_exe = int(time_default)
            except:
                self.time_to_exe = 0
        else:
            try:
                self.time_to_exe = int(time_value.split('-')[0])
            except Exception:
                self.time_to_exe = 0
        
        # --------------------------------------------------------------
        # МИНИМАЛЬНЫЙ ЗАКАЗ
        # --------------------------------------------------------------
        min_order_value = self.safe_strip(self.min_order)
        if min_order_value == '':
            try:
                min_order_default = self.safe_strip(self.default_values.get('min_order_def', '0'))
                self.min_order = int(min_order_default)
            except:
                self.min_order = 0
        else:
            try:
                self.min_order = int(min_order_value)
            except Exception:
                self.min_order = 0

        # --------------------------------------------------------------
        # СКЛАД
        # --------------------------------------------------------------
        storage_value = self.safe_strip(self.storage)
        if storage_value == '':
            self.storage = self.safe_strip(self.default_values.get('storage_def', ''))
        else:
            self.storage = storage_value
        
        # --------------------------------------------------------------
        # ДОПОЛНИТЕЛЬНЫЕ ПОЛЯ
        # --------------------------------------------------------------
        used_value = self.safe_strip(self.used)
        if used_value == '':
            self.used = self.safe_strip(self.default_values.get('used_def', ''))
        else:
            self.used = used_value
        
        images_value = self.safe_strip(self.images)
        if images_value == '':
            self.images = self.safe_strip(self.default_values.get('images_def', ''))
        else:
            self.images = images_value
        
        certificate_value = self.safe_strip(self.certificate)
        if certificate_value == '':
            self.certificate = self.safe_strip(self.default_values.get('certificate_def', ''))
        else:
            self.certificate = certificate_value
        
        dop_1_value = self.safe_strip(self.dop_1)
        if dop_1_value == '':
            self.dop_1 = self.safe_strip(self.default_values.get('dop_1_def', ''))
        else:
            self.dop_1 = dop_1_value
        
        dop_2_value = self.safe_strip(self.dop_2)
        if dop_2_value == '':
            self.dop_2 = self.safe_strip(self.default_values.get('dop_2_def', ''))
        else:
            self.dop_2 = dop_2_value
        
        dop_3_value = self.safe_strip(self.dop_3)
        if dop_3_value == '':
            self.dop_3 = self.safe_strip(self.default_values.get('dop_3_def', ''))
        else:
            self.dop_3 = dop_3_value
        
        dop_4_value = self.safe_strip(self.dop_4)
        if dop_4_value == '':
            self.dop_4 = self.safe_strip(self.default_values.get('dop_4_def', ''))
        else:
            self.dop_4 = dop_4_value
        
        dop_5_value = self.safe_strip(self.dop_5)
        if dop_5_value == '':
            self.dop_5 = self.safe_strip(self.default_values.get('dop_5_def', ''))
        else:
            self.dop_5 = dop_5_value
        
        
    # --------------------------------------------------------------
    
    #Метод получения строки на основе объекта (строка соответствует структуре таблицы shop_docpart_prices_data)
    def get_like_table_string(self, price_id):
        return "NULL;" + str(price_id) + ";" + str(self.manufacturer) + ";" + str(self.article) + ";" + str(self.article_show) + ";" + str(self.name) + ";" + str(self.exist) + ";" + str(self.price) + ";" + str(self.time_to_exe) + ";" + str(self.storage) + ";" + str(self.min_order) + ";" + str(self.used) + ";" + str(self.images) + ";" + str(self.certificate) + ";" + str(self.dop_1) + ";" + str(self.dop_2) + ";" + str(self.dop_3) + ";" + str(self.dop_4) + ";" + str(self.dop_5) + ";" + str(0) + "\n"
    
    # --------------------------------------------------------------
    
    #Метод получения кортежа на основе объекта (состав и порядок соответствуют структуре таблицы shop_docpart_prices_data)
    def get_like_tuple(self, price_id):
        return ( None, price_id, self.manufacturer, self.article, self.article_show, self.name, self.exist, self.price, self.time_to_exe, self.storage, self.min_order, self.used, self.images, self.certificate, self.dop_1, self.dop_2, self.dop_3, self.dop_4, self.dop_5, 0)
    
    # --------------------------------------------------------------
    
# --------------------------------------------------------------
# --------------------------------------------------------------