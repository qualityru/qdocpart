<?php
defined('_ASTEXE_') or die('No access');

class DP_Paginator
{
	private $total_items = 0;
	private $per_page = 20;
	private $current_page = 0;
	private $total_pages = 0;

	public function __construct($total_items, $per_page, $current_page = 0)
	{
		$this->total_items = max(0, (int)$total_items);
		$this->per_page = max(1, (int)$per_page);
		$this->total_pages = (int)ceil($this->total_items / $this->per_page);

		$current_page = (int)$current_page;
		if ($current_page < 0) {
			$current_page = 0;
		}
		if ($this->total_pages > 0 && $current_page > $this->total_pages - 1) {
			$current_page = $this->total_pages - 1;
		}

		$this->current_page = $current_page;
	}

	public function getTotalItems()
	{
		return $this->total_items;
	}

	public function getPerPage()
	{
		return $this->per_page;
	}

	public function getCurrentPage()
	{
		return $this->current_page;
	}

	public function getTotalPages()
	{
		return $this->total_pages;
	}

	public function getOffset()
	{
		return $this->current_page * $this->per_page;
	}

	public function hasPages()
	{
		return $this->total_pages > 1;
	}

	public function getPages()
	{
		if ($this->total_pages < 1) {
			return array();
		}
		return range(0, $this->total_pages - 1);
	}

	public function renderSwitches($base_url, $page_param = "s_page")
	{
		if (!$this->hasPages()) {
			return "";
		}

		$glue = (strpos($base_url, "?") === false) ? "?" : "&";
		$html = '<div class="row">';
		$html .= '<div class="col-lg-12 text-center">';
		$html .= '<div class="dataTables_paginate paging_simple_numbers">';
		$html .= '<ul class="pagination">';

		foreach ($this->getPages() as $i) {
			$previous = ($i === 0) ? "previous" : "";
			$next = ($i === $this->total_pages - 1) ? "next" : "";
			$class = trim("paginate_button " . $previous . " " . $next);

			if ($i === $this->current_page) {
				$html .= '<li class="' . $class . ' active"><a href="javascript:void(0);">' . $i . '</a></li>';
				continue;
			}

			$url = $base_url . $glue . $page_param . "=" . $i;
			$html .= '<li class="' . $class . '"><a href="' . htmlspecialchars($url, ENT_QUOTES, "UTF-8", false) . '">' . $i . '</a></li>';
		}

		$html .= '</ul></div></div></div>';
		return $html;
	}
}
