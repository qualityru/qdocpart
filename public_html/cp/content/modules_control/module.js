//Для панели управления
jQuery(document).ready(function() {
	jQuery(document).on('click', '#add_new_slider_image', function(e) {
		e.preventDefault();

		let form_selector= jQuery(this).closest('form').data('selector');

		let last_index = jQuery(`#${form_selector} tbody tr`).last().attr('row_key') * 1;

		if(isNaN(last_index)) last_index = 0;

		let image_key = last_index + 1;

		const input_id = `${form_selector}_${image_key}_image`;
	
		const rowHTML = `
			<tr row_key="${image_key}">
				<td style="width:30px;"><i class="fas fa-arrows-alt drag-handle" style="cursor:move;"></i></td>
				<td style="width:50px;">
					<input type="text" name="${form_selector}[${image_key}][order]" class="form-control" value="${image_key}">
				</td>
				<td>
					<input type="text" id="${input_id}" name="${form_selector}[${image_key}][image]" class="form-control">
				</td>
				<td style="width:260px;">
					<input type="text" name="${form_selector}[${image_key}][link]" class="form-control">
				</td>
				<td style="width:160px;">
					<button onclick="point_file('${input_id}');" class="btn btn-success" type="button">
						<i class="fa fa-file"></i> <span class="bold">Выбрать файл</span>
					</button>
				</td>
				<td style="width:50px;">
					<a title="Удалить изображение" class="btn btn-sm btn-primary delete_slider_image">
						<i class="fa fa-times"></i>
					</a>
				</td>
			</tr>`;

		let newRow = jQuery(rowHTML).appendTo(`#${form_selector} tbody`);
	});

	jQuery(document).on('click', '#add_new_banner_image', function(e) {
		e.preventDefault();

		let form_selector= jQuery(this).closest('form').data('selector');

		let last_index = jQuery(`#${form_selector} tbody tr`).last().attr('row_key') * 1;

		if(isNaN(last_index)) last_index = 0;

		let image_key = last_index + 1;

		const input_id = `${form_selector}_${image_key}_image`;
	
		const rowHTML = `
			<tr row_key="${image_key}">
				<td style="width:30px;"><i class="fas fa-arrows-alt drag-handle" style="cursor:move;"></i></td>
				<td style="width:50px;">
					<input type="text" name="${form_selector}[${image_key}][order]" class="form-control" value="${image_key}">
				</td>
				<td>
					<input type="text" id="${input_id}" name="${form_selector}[${image_key}][image]" class="form-control">
				</td>
				<td>
					<input type="text" id="${input_id}" name="${form_selector}[${image_key}][text]" class="form-control">
				</td>
				<td style="width:260px;">
					<input type="text" name="${form_selector}[${image_key}][link]" class="form-control">
				</td>
				<td style="width:160px;">
					<button onclick="point_file('${input_id}');" class="btn btn-success" type="button">
						<i class="fa fa-file"></i> <span class="bold">Выбрать файл</span>
					</button>
				</td>
				<td style="width:50px;">
					<a title="Удалить изображение" class="btn btn-sm btn-primary delete_slider_image">
						<i class="fa fa-times"></i>
					</a>
				</td>
			</tr>`;

		let newRow = jQuery(rowHTML).appendTo(`#${form_selector} tbody`);
	});

	jQuery(document).on('click', '#add_new_select_icons', function(e) {
		e.preventDefault();

		let form_selector= jQuery(this).closest('form').data('selector');

		let last_index = jQuery(`#${form_selector} tbody tr`).last().attr('row_key') * 1;

		if(isNaN(last_index)) last_index = 0;

		let image_key = last_index + 1;

		const input_id = `${form_selector}_${image_key}_image`;
	
		const rowHTML = `
			<tr row_key="${image_key}">
				<td style="width:30px;"><i class="fas fa-arrows-alt drag-handle" style="cursor:move;"></i></td>
				<td style="width:50px;">
					<input type="text" name="${form_selector}[${image_key}][order]" class="form-control">
				</td>
				<td>
					<input type="text" id="${input_id}" name="${form_selector}[${image_key}][image]" class="form-control">
				</td>
				<td>
					<input type="text" id="${input_id}" name="${form_selector}[${image_key}][text]" class="form-control">
				</td>
				<td style="width:260px;">
					<input type="text" name="${form_selector}[${image_key}][link]" class="form-control">
				</td>
				<td>
					<input type="text" name="${form_selector}[${image_key}][icon_key]" class="form-control">
				</td>
				<td style="width:160px;">
					<button onclick="point_file('${input_id}');" class="btn btn-success" type="button">
						<i class="fa fa-file"></i> <span class="bold">Выбрать файл</span>
					</button>
				</td>
				<td style="width:50px;">
					<a title="Удалить изображение" class="btn btn-sm btn-primary delete_slider_image">
						<i class="fa fa-times"></i>
					</a>
				</td>
			</tr>`;

		let newRow = jQuery(rowHTML).appendTo(`#${form_selector} tbody`);
	});

	jQuery(document).on('click', '.delete_slider_image', function(e) {
		e.preventDefault();
		
		jQuery(this).closest('tr').remove();
	});


	const sliderTable = document.getElementById("slider_images_table_body");
	const bannerTable = document.getElementById("banner_images_table_body");
	const iconsTable = document.getElementById("select_icons_table_body");

	if(typeof Sortable !== 'undefined') {
		if(sliderTable) {
			Sortable.create(sliderTable, {
				animation: 150,
				handle: ".drag-handle",
				onEnd: function () {
					const rows = sliderTable.querySelectorAll("tr");
					rows.forEach((row, index) => {
						const input = row.querySelector('input[name$="[order]"]');
						if (input) input.value = index + 1;
					});
				}
			});
		}
		if(bannerTable) {
			Sortable.create(bannerTable, {
				animation: 150,
				handle: ".drag-handle",
				onEnd: function () {
					const rows = bannerTable.querySelectorAll("tr");
					rows.forEach((row, index) => {
						const input = row.querySelector('input[name$="[order]"]');
						if (input) input.value = index + 1;
					});
				}
			});
		}
		if(iconsTable) {
			Sortable.create(iconsTable, {
				animation: 150,
				handle: ".drag-handle",
				onEnd: function () {
					const rows = iconsTable.querySelectorAll("tr");
					rows.forEach((row, index) => {
						const input = row.querySelector('input[name$="[order]"]');
						if (input) input.value = index + 1;
					});
				}
			});
		}
	}

	function initControlPanelTabs() {
		const mainTabs = document.querySelector(".cp-tabs__mainTabs");
		const filterTabs = document.querySelector(".cp-tabs__filterTabs");
		const filterSlider = document.querySelector(".cp-tabs__filterSlider");
		if (!mainTabs || !filterTabs || !filterSlider) {
			return;
		}

		const tabContents = mainTabs.querySelectorAll("[data-tab]");
		const filterButtons = document.querySelectorAll(".cp-tabs__filterBtn");

		const handleActiveTab = (tabs, event, className) => {
			const target = event.target;
			if (!target || !target.classList || !target.classList.contains("cp-tabs__filterBtn")) {
				return;
			}

			const selectedTab = target.dataset.tab;
			for (let i = 0; i < tabs.length; i++) {
				tabs[i].classList.remove(className);
			}
			for (let i = 0; i < tabContents.length; i++) {
				tabContents[i].classList.remove("tab-active");
			}

			target.classList.add(className);

			const activeContent = mainTabs.querySelector(`[data-tab="${selectedTab}"]`);
			if (activeContent) {
				activeContent.classList.add("tab-active");
			}
		};

		filterTabs.addEventListener("click", function (event) {
			const target = event.target;
			if (!target || !target.classList || !target.classList.contains("cp-tabs__filterBtn")) {
				return;
			}

			const targetTranslateValue = target.dataset.translateValue;
			const rect = filterSlider.querySelector(".slider-rect");
			if (rect && typeof targetTranslateValue !== "undefined") {
				rect.style.transform = `translateX(${targetTranslateValue})`;
			}

			handleActiveTab(filterButtons, event, "filter-active");
		});
	}

	initControlPanelTabs();
	initEditModulePage();

	// Логика страницы менеджера модулей
	const modulesManagerData = window.modulesManagerData || null;
	if (!modulesManagerData) {
		return;
	}

	const elementsArray = modulesManagerData.elementsArray || [];
	const elementsIdArray = modulesManagerData.elementsIdArray || [];

	function getCheckedElements() {
		const checked_ids = [];
		for (let i = 0; i < elementsArray.length; i++) {
			const item = document.getElementById(elementsArray[i]);
			if (item && item.checked == true) {
				checked_ids.push(elementsIdArray[i]);
			}
		}
		return checked_ids;
	}

	function onCheckUncheckAll() {
		const state = document.getElementById("check_uncheck_all").checked;
		for (let i = 0; i < elementsArray.length; i++) {
			const item = document.getElementById(elementsArray[i]);
			if (item) {
				item.checked = state;
			}
		}
	}

	function onOneCheckChanged() {
		for (let i = 0; i < elementsArray.length; i++) {
			const item = document.getElementById(elementsArray[i]);
			if (item && item.checked == false) {
				document.getElementById("check_uncheck_all").checked = false;
				break;
			}
		}
	}

	function setEditMode(mode) {
		$.getJSON(
			`${modulesManagerData.setEditModeUrl}?csrf_guard_key=${encodeURIComponent(modulesManagerData.csrf_guardKey)}&edit_mode=${encodeURIComponent(mode)}&callback=?`,
			function () {
				location = modulesManagerData.managerUrl;
			}
		);
	}
	
	function activateModules(module, activate_value) {
		if (module == 0) {
			document.getElementById("modules_list").value = JSON.stringify(getCheckedElements());
			if (document.getElementById("modules_list").value == "[]") {
				alert("Нет отмеченых модулей");
				return;
			}
		} else {
			document.getElementById("modules_list").value = "[" + module + "]";
		}

		let activate_value_int = 0;
		if(activate_value) {
			activate_value_int = 1;
		}

		document.getElementById("modules_action_type").value = "activated";
		document.getElementById("flag_value").value = activate_value_int;
		document.forms["modules_manager_action_form"].submit();
	}

	function deleteModules(module) {
		if (module == 0) {
			document.getElementById("modules_list").value = JSON.stringify(getCheckedElements());
			if (document.getElementById("modules_list").value == "[]") {
				alert("Нет отмеченых модулей");
				return;
			}
		} else {
			document.getElementById("modules_list").value = "[" + module + "]";
		}

		if (!confirm("Указанные модули будут безвозвратно удалены. Продолжить?")) {
			return;
		}

		document.getElementById("modules_action_type").value = "delete";
		document.forms["modules_manager_action_form"].submit();
	}

	function openPrototypeWindow() {
		jQuery("#modalWindow_1").modal();
	}

	const openPrototypeButton = document.getElementById("open_prototype");
	if (openPrototypeButton) {
		openPrototypeButton.addEventListener("click", function (e) {
			e.preventDefault();
			openPrototypeWindow();
		});
	}

	const deleteSelectedButton = document.getElementById("delete_selected");
	if (deleteSelectedButton) {
		deleteSelectedButton.addEventListener("click", function (e) {
			e.preventDefault();
			deleteModules(0);
		});
	}

	const activateSelectedButton = document.getElementById("activate_selected");
	if (activateSelectedButton) {
		activateSelectedButton.addEventListener("click", function (e) {
			e.preventDefault();
			activateModules(0, true);
		});
	}

	const deactivateSelectedButton = document.getElementById("deactivate_selected");
	if (deactivateSelectedButton) {
		deactivateSelectedButton.addEventListener("click", function (e) {
			e.preventDefault();
			activateModules(0, false);
		});
	}

	const editModeButtons = document.querySelectorAll("[data-set-edit-mode]");
	for (let i = 0; i < editModeButtons.length; i++) {
		editModeButtons[i].addEventListener("click", function (e) {
			e.preventDefault();
			setEditMode(this.getAttribute("data-set-edit-mode"));
		});
	}

	const toggleAllCheckbox = document.getElementById("check_uncheck_all");
	if (toggleAllCheckbox) {
		toggleAllCheckbox.addEventListener("change", onCheckUncheckAll);
	}

	for (let i = 0; i < elementsArray.length; i++) {
		const checkbox = document.getElementById(elementsArray[i]);
		if (checkbox) {
			checkbox.addEventListener("change", onOneCheckChanged);
		}
	}

	const activationButtons = document.querySelectorAll(".toggle-activation");
	for (let i = 0; i < activationButtons.length; i++) {
		activationButtons[i].addEventListener("click", function (e) {
			e.preventDefault();
			activateModules(parseInt(this.getAttribute("data-module-id"), 10), this.getAttribute("data-activate-value") == "1");
		});
	}
});


function parseFormData(form, rootKey) {
	const formData = new FormData(form);
	const result = {};
	const temp = {};

	for (const [fullName, value] of formData.entries()) {
		const keys = fullName
			.replace(/\]/g, '')
			.split('[');

		let current = temp;

		for (let i = 0; i < keys.length; i++) {
			const key = keys[i] === '' ? (current.length || 0) : keys[i];

			if (i === keys.length - 1) {
        current[key] = value;
      } else {
        if (!current[key] || typeof current[key] !== 'object') {
          current[key] = Array.isArray(current) ? [] : {};
        }
        current = current[key];
      }
		}
	}

  for (const key in temp[rootKey]) {
    const item = temp[rootKey][key];
    const newKey = item?.order ?? key;
    result[newKey] = item;
  }

  return { [rootKey]: result };
}

// Функции используются inline-обработчиками в edit_module.php
window.openPositionWindow = function () {
	if (typeof jQuery === "undefined") {
		return;
	}

	jQuery("#modalWindow_positions").modal();
	if (typeof window.showTemplatePositions === "function") {
		window.showTemplatePositions();
	}
};

window.setPosition = function (position) {
	const positionInput = document.getElementById("position_input");
	if (positionInput) {
		positionInput.value = position;
	}

	if (typeof jQuery !== "undefined") {
		jQuery("#modalWindow_positions").modal("hide");
	}
};

window.save_module = function () {
	const editModuleData = window.editModuleData || null;
	if (!editModuleData) {
		return;
	}

	if (editModuleData.contentType === "text" && typeof tinymce !== "undefined" && tinymce.activeEditor) {
		const contentInput = document.getElementById("content");
		if (contentInput) {
			contentInput.value = tinymce.activeEditor.getContent();
		}
	}

	const captionInput = document.getElementById("caption_input");
	if (!captionInput || captionInput.value === "") {
		if (typeof webix !== "undefined" && typeof webix.message === "function") {
			webix.message({
				type: "error",
				text: "Заполните заголовок"
			});
		}
		return;
	}
	document.getElementById("caption").value = captionInput.value;
	document.getElementById("position").value = document.getElementById("position_input").value;
	document.getElementById("activated").value = document.getElementById("activated_checkbox").checked ? 1 : 0;
	document.getElementById("for_all").value = document.getElementById("for_all_checkbox").checked ? 1 : 0;
	document.getElementById("show_caption").value = document.getElementById("show_caption_checkbox").checked ? 1 : 0;
	document.getElementById("order").value = document.getElementById("order_input").value;
	if (window.content_tree) {
		document.getElementById("content_array").value = JSON.stringify(window.content_tree.getChecked());
	}

	const dataStructure = editModuleData.dataStructure || [];
	const dataValue = {};
	for (let i = 0; i < dataStructure.length; i++) {
		if (dataStructure[i]["is_custom"] && dataStructure[i]["is_custom"] == 1) {
			const dataStructureKey = dataStructure[i]["name"];
			const myForm = document.getElementById(dataStructure[i]["name"]);
			const myFormData = parseFormData(myForm, dataStructureKey);

			if (myFormData.hasOwnProperty(dataStructure[i]["name"])) {
				dataValue[dataStructure[i]["name"]] = myFormData[dataStructure[i]["name"]];
			} else {
				dataValue[dataStructure[i]["name"]] = myFormData;
			}
		} else if (document.getElementById(dataStructure[i]["name"]).type == "checkbox") {
			dataValue[dataStructure[i]["name"]] = document.getElementById(dataStructure[i]["name"]).checked ? 1 : 0;
		} else if (dataStructure[i]["type"] == "select_template") {
			const settingName = dataStructure[i]["name"];
			dataValue[dataStructure[i]["name"]] = document.querySelector(`input[name="${settingName}"]:checked`).value;
		} else {
			dataValue[dataStructure[i]["name"]] = document.getElementById(dataStructure[i]["name"]).value;
		}
	}

	document.getElementById("data_value").value = JSON.stringify(dataValue);
	if (window.groups_tree) {
		document.getElementById("groups_allowed").value = JSON.stringify(window.groups_tree.getChecked());
	}
	document.forms["save_module_form"].submit();
};

window.showTemplatePositions = function () {
	const editModuleData = window.editModuleData || null;
	const selector = document.getElementById("templates_selector");
	const list = document.getElementById("template_positions_list");
	if (!editModuleData || !selector || !list) {
		return;
	}

	const templatesPositions = editModuleData.templatesPositions || {};
	const currentTemplate = selector.value;
	const positions = templatesPositions[currentTemplate] || [];
	let html = "";
	for (let i = 0; i < positions.length; i++) {
		html += `<div class="col-lg-4"><a href="javascript:void(0);" data-position-name="${positions[i].name}" class="template-position-item">${positions[i].caption}</a></div>`;
	}
	list.innerHTML = html;
};

function initEditModulePage() {
	const editModuleData = window.editModuleData || null;
	if (!editModuleData || typeof webix === "undefined") {
		return;
	}

	function isGroupForBackend(nodeId, tree, fallbackNode) {
		if (!tree || typeof tree.getItem !== "function") {
			return fallbackNode && fallbackNode.for_backend == true;
		}

		const node = tree.getItem(nodeId);
		if (!node) {
			return false;
		}
		if (node.for_backend == true) {
			return true;
		}
		if (node.$parent != 0) {
			return isGroupForBackend(node.$parent, tree);
		}
		return false;
	}

	const groupsContainer = document.getElementById("container_G");
	if (groupsContainer) {
		window.groups_tree = new webix.ui({
			template: function(obj, common) {
				let checkbox = "";
				let valueText = "";
				if (!editModuleData.isFrontend) {
					if (isGroupForBackend(obj.id, window.groups_tree, obj) === true) {
						checkbox = common.checkbox(obj, common);
						valueText = "<span>" + obj.value + "</span>";
					} else {
						checkbox = "<input type='checkbox' class='webix_tree_checkbox' disabled='disabled'>";
						valueText = "<span><font style=\"color:#AAA\">" + obj.value + "</font></span>";
					}
				} else {
					checkbox = common.checkbox(obj, common);
					valueText = "<span>" + obj.value + "</span>";
				}

				let icon = "";
				if (obj.for_registrated == true) {
					icon += `<img src="${editModuleData.icons.check}" class="col_img" style="width:18px; height:18px; float:right; margin:0px 4px 8px 4px;">`;
				}
				if (obj.for_guests == true) {
					icon += `<img src="${editModuleData.icons.guest}" class="col_img" style="width:18px; height:18px; float:right; margin:0px 4px 8px 4px;">`;
				}
				if (obj.for_backend == true) {
					icon += `<img src="${editModuleData.icons.shield}" class="col_img" style="width:18px; height:18px; float:right; margin:0px 4px 8px 4px;">`;
				}
				if (obj.unblocked == 0) {
					icon += `<img src="${editModuleData.icons.lock}" class="col_img" style="width:18px; height:18px; float:right; margin:0px 4px 8px 4px;">`;
				}
				return common.icon(obj, common) + checkbox + common.folder(obj, common) + icon + valueText;
			},
			editable: false,
			container: "container_G",
			view: "tree",
			select: true,
			drag: false
		});

		webix.event(window, "resize", function() {
			if (window.groups_tree) {
				window.groups_tree.adjust();
			}
		});

		window.groups_tree.parse(editModuleData.groupTreeDump || []);
		window.groups_tree.openAll();
		const groupsAllowed = editModuleData.groupsAllowed || [];
		for (let i = 0; i < groupsAllowed.length; i++) {
			window.groups_tree.checkItem(groupsAllowed[i]);
		}
	}

	const contentContainer = document.getElementById("content_div");
	if (contentContainer) {
		window.content_tree = new webix.ui({
			template: function(obj, common) {
				let valueText = "<span>" + obj.value + "</span>";
				const checkbox = common.checkbox(obj, common);
				const folder = common.folder(obj, common);
				let iconSystem = "";
				if (obj.system_flag == true) {
					iconSystem = `<img src="${editModuleData.icons.gear}" class="col_img" style="float:right; margin:0px 4px 8px 4px;">`;
				}
				if (obj.published_flag == false) {
					iconSystem += `<img src="${editModuleData.icons.lock}" class="col_img" style="float:right; margin:0px 4px 8px 4px;">`;
					valueText = "<span style=\"color:#AAA\">" + obj.value + "</span>";
				}
				if (obj.main_flag == 1) {
					iconSystem += `<img src="${editModuleData.icons.star}" class="col_img" style="float:right; margin:0px 4px 8px 4px;">`;
					valueText = "<span style=\"font-weight:bold\">" + obj.value + "</span>";
				}
				return common.icon(obj, common) + checkbox + folder + iconSystem + valueText;
			},
			editable: false,
			container: "content_div",
			view: "tree",
			select: true,
			drag: false
		});

		webix.event(window, "resize", function() {
			if (window.content_tree) {
				window.content_tree.adjust();
			}
		});

		const siteContent = editModuleData.contentTreeDump || [];
		window.content_tree.parse(siteContent);

		function checkCurrentContent(data) {
			for (let i = 0; i < data.length; i++) {
				if (Array.isArray(data[i].modules_array) && data[i].modules_array.indexOf(editModuleData.moduleId) >= 0) {
					window.content_tree.checkItem(data[i].id);
				}
				if (data[i].$count > 0 && Array.isArray(data[i].data)) {
					checkCurrentContent(data[i].data);
				}
			}
		}
		checkCurrentContent(siteContent);

		const checkAllBtn = document.getElementById("content_tree_check_all");
		if (checkAllBtn) {
			checkAllBtn.addEventListener("click", function () {
				if (window.content_tree) {
					window.content_tree.checkAll();
				}
			});
		}
		const uncheckAllBtn = document.getElementById("content_tree_uncheck_all");
		if (uncheckAllBtn) {
			uncheckAllBtn.addEventListener("click", function () {
				if (window.content_tree) {
					window.content_tree.uncheckAll();
				}
			});
		}
	}

	const templatesSelector = document.getElementById("templates_selector");
	if (templatesSelector) {
		templatesSelector.addEventListener("change", function () {
			window.showTemplatePositions();
		});
		window.showTemplatePositions();
	}

	const saveAction = document.getElementById("save_module_action");
	if (saveAction) {
		saveAction.addEventListener("click", function (event) {
			event.preventDefault();
			window.save_module();
		});
	}

	const openPositionButton = document.getElementById("open_position_window");
	if (openPositionButton) {
		openPositionButton.addEventListener("click", function (event) {
			event.preventDefault();
			window.openPositionWindow();
		});
	}

	document.addEventListener("click", function (event) {
		const link = event.target.closest(".template-position-item");
		if (!link) {
			return;
		}
		event.preventDefault();
		const positionName = link.getAttribute("data-position-name");
		if (positionName) {
			window.setPosition(positionName);
		}
	});

	if (editModuleData.contentType === "text" && typeof tinymce !== "undefined") {
		tinymce.init({
			selector: "textarea.tinymce_editor",
			plugins: [
				"advlist autolink lists link image charmap print preview anchor",
				"searchreplace visualblocks code fullscreen",
				"insertdatetime media table contextmenu paste textcolor"
			],
			toolbar: [
				"newdocument | bold italic underline strikethrough | alignleft aligncenter alignright alignjustify | styleselect | formatselect | fontselect | fontsizeselect | ",
				"cut copy paste | bullist numlist | outdent indent | blockquote | undo redo | removeformat subscript superscript | link image | forecolor backcolor"
			],
			init_instance_callback: function (editor) {
				editor.setContent(editModuleData.contentInitialValue || "");
			}
		});
	}
}