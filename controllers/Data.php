<?php

/**
 * MemberData Configuration Controller
 * 
 * @package             memberdata
 * @author              Michiel Uitdehaag
 * @copyright           2020 Michiel Uitdehaag for muis IT
 * @licenses            GPL-3.0-or-later
 *
 * This file is part of memberdata.
 *
 * memberdata is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * memberdata is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with memberdata.  If not, see <https://www.gnu.org/licenses/>.
 */

namespace MemberData\Controllers;

use MemberData\Models\Member;
use MemberData\Models\Eva;
use MemberData\Models\Sheet;
use MemberData\Lib\Display;
use MemberData\Models\QueryBuilder;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class Data extends Base
{
    private $joinAliases = [];

    public function index($data)
    {
        $this->authenticate();
        $settings = [
            "sheet" => $data['model']['sheet'] ?? 0,
            "offset" => $data['model']['offset'] ?? 0,
            "pagesize" => $data["model"]['pagesize'] ?? 25,
            "filter" => $data['model']['filter'] ?? null,
            "sorter" => $data['model']['sorter'] ?? null,
            "sortDirection" => $data['model']['sortDirection'] ?? 'asc',
            "cutoff" => $data["model"]['cutoff'] ?? 100
        ];

        $result = \apply_filters(Display::PACKAGENAME . '_find_members', $settings);

        return [
            'total' => $result['count'],
            'list' => $result['list'],
            'filters' => $this->determineFilters($settings['sheet'])
        ];
    }

    public function export($data)
    {
        $this->authenticate();
        $settings = [
            "sheet" => $data['model']['sheet'] ?? 0,
            "filter" => $data['model']['filter'] ?? null,
            "sorter" => $data['model']['sorter'] ?? null,
            "sortDirection" => $data['model']['sortDirection'] ?? 'asc'
        ];

        $result = \apply_filters(Display::PACKAGENAME . '_find_members', $settings);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $config = self::getConfig($settings['sheet']);
        $i = 1;
        $j = 1;
        $sheet->setCellValueByColumnAndRow($i++, $j, 'id');
        foreach ($config as $attribute) {
            $sheet->setCellValueByColumnAndRow($i++, $j, $attribute['name']);
        }

        $j += 1;
        foreach ($result['list'] as $result) {
            $i = 1;
            $sheet->setCellValueByColumnAndRow($i++, $j, $result['id']);
            foreach ($config as $attribute) {
                $v = isset($result[$attribute['name']]) ? $result[$attribute['name']] : '';
                $sheet->setCellValueByColumnAndRow($i++, $j, $v);
            }
            $j++;
        }

        $writer = new Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="export.xlsx"');
        $writer->save('php://output');
        exit(0);
    }

    private function determineFilters($sheet)
    {
        $filters = array();
        $config = self::getConfig($sheet);
        $memberModel = new Member();
        foreach ($config as $attribute) {
            if (isset($attribute['filter']) && $attribute['filter'] == 'Y') {
                $values = \apply_filters(
                    Display::PACKAGENAME . '_values',
                    [
                        'values' => [],
                        'sheet' => intval($sheet),
                        'field' => $attribute['name']
                    ]
                );
                $filters[$attribute['name']] = $values['values'];
            }
        }
        return $filters;
    }

    public function delete($data)
    {
        $this->authenticate();

        $memberId = isset($data['model']['id']) ? $data['model']['id'] : 0;
        $memberModel = new Member($memberId);
        $memberModel->load();

        if (!$memberModel->isNew()) {
            $memberModel->softDelete();
        }
        return true;
    }

    public function saveMember($data)
    {
        $this->authenticate();
        $memberData = isset($data['model']['member']) ? $data['model']['member'] : null;
        $memberModel = new Member($memberData['id'] ?? null);
        $memberModel->load();

        $sheetId = $memberModel->sheet_id;
        $config = self::getConfig($sheetId);

        if (!$memberModel->isNew() && !empty($memberData)) {
            // save a whole model of attributes
            // copy all supported attributes, drop the rest
            // do not overwrite attributes that we support but
            // have no value.
            $newData = [];
            $availableAttributes = array_keys($memberData);
            foreach ($config as $attribute) {
                $attrname = $attribute['name'] ?? '';
                // special test to allow null values (isset fails when the value is null)
                if (in_array($attrname, $availableAttributes)) {
                    $newData[$attrname] = $memberData[$attrname] ?? null;
                }
            }
            $memberData = $newData;

            $settings = [
                'member' => $memberModel,
                'attributes' => $memberData,
                'messages' => []
            ];
            $settings = \apply_filters(Display::PACKAGENAME . '_save_attributes', $settings);
            return ["messages" => $settings['messages']];
        }
        return false;
    }

    public function addMember($data)
    {
        $this->authenticate();
        $sheetId = $data['model']['sheet'] ?? null;
        $sheet = new Sheet($sheetId);
        if (!$sheet->isNew()) {
            $config = self::getConfig($sheetId);

            $memberModel = new Member();
            $memberModel->sheet_id = $sheet->getKey();
            $memberModel = \apply_filters(Display::PACKAGENAME . '_save_member', $memberModel);
            return $memberModel->export();
        }
        return false;
    }

    /**
     * Retrieve the two member rows to merge and pass them through the
     * _pre_merge_members filter; the filtered output is shown in the
     * front-end merge form.
     */
    public function mergeRetrieve($data)
    {
        $this->authenticate();
        $sheetId = intval($data['model']['sheet'] ?? 0);
        $ids = [intval($data['model']['id1'] ?? 0), intval($data['model']['id2'] ?? 0)];
        if ($ids[0] <= 0 || $ids[1] <= 0 || $ids[0] === $ids[1] || $sheetId <= 0) {
            return false;
        }

        $rows = $this->mergeRows($sheetId, $ids);
        if ($rows === false || sizeof($rows) != 2) {
            return false;
        }

        $settings = \apply_filters(
            Display::PACKAGENAME . '_pre_merge_members',
            [
                'sheet' => $sheetId,
                'rows' => $rows
            ]
        );
        return [
            'sheet' => $sheetId,
            'rows' => $settings['rows'] ?? $rows,
            'config' => self::getConfig($sheetId)
        ];
    }

    /**
     * Save the merged member row: the submitted attribute selection is
     * passed through the _merge_members filter (which receives the original
     * rows and the result) and the result is saved through the normal save
     * path; the other row is soft-deleted.
     */
    public function mergeSave($data)
    {
        $this->authenticate();
        $sheetId = intval($data['model']['sheet'] ?? 0);
        $keepId = intval($data['model']['id'] ?? 0);
        $dropId = intval($data['model']['delete'] ?? 0);
        $attributes = $data['model']['member'] ?? null;

        if ($sheetId <= 0 || $keepId <= 0 || $dropId <= 0 || $keepId === $dropId || !is_array($attributes)) {
            return false;
        }

        // re-retrieve both rows in the same format as the retrieve call so
        // child plugins get the same input in both filters
        $rows = $this->mergeRows($sheetId, [$keepId, $dropId]);
        if ($rows === false || sizeof($rows) != 2) {
            return false;
        }

        // validate the ids server-side: they must be the two rows of this sheet
        $rowIds = array_map(fn($row) => intval($row['id'] ?? $row['ID'] ?? 0), $rows);
        sort($rowIds);
        if (sizeof(array_unique([$keepId, $dropId])) != 2 ||
            !in_array($keepId, $rowIds) || !in_array($dropId, $rowIds)) {
            return false;
        }

        // remove the ID key from the merged attributes before storing
        $result = ['ID' => $keepId];
        foreach ($attributes as $name => $value) {
            if ($name !== 'ID' && $name !== 'id') {
                $result[$name] = $value;
            }
        }

        $settings = \apply_filters(
            Display::PACKAGENAME . '_merge_members',
            [
                'sheet' => $sheetId,
                'rows' => $rows,
                'result' => $result
            ]
        );
        $result = $settings['result'];

        // save the merged data through the normal save path
        $memberData = [];
        foreach ($result as $name => $value) {
            if ($name !== 'ID' && $name !== 'id') {
                $memberData[$name] = $value;
            }
        }
        $retval = $this->saveMember(['model' => ['member' => array_merge(['id' => $keepId], $memberData)]]);
        if ($retval !== false) {
            $dropModel = new Member($dropId);
            $dropModel->load();
            if (!$dropModel->isNew()) {
                $dropModel->softDelete();
            }
            return true;
        }
        return false;
    }

    /**
     * Retrieve the member rows for the given ids of the given sheet as
     * attribute arrays with an extra 'ID' key (the surviving rows are
     * ordered left-to-right by ascending id).
     */
    private function mergeRows(int $sheetId, array $ids)
    {
        $memberModel = new Member();
        $results = $memberModel->collectAttributes(
            $memberModel->select('*')->where('sheet_id', $sheetId)->whereIn('id', $ids)->get()
        );
        if (sizeof($results) != 2) {
            return false;
        }
        // order by ascending id
        usort($results, fn($a, $b) => $a['id'] <=> $b['id']);
        return array_map(fn($row) => ['ID' => $row['id']] + $row, $results);
    }
}
