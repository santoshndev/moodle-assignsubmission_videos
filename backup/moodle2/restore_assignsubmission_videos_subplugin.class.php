<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Restore support for submitted video files.
 *
 * @package    assignsubmission_videos
 * @copyright  2026 Santosh Nagargoje <santosh.nag2217@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Restore video files into the submission file area.
 *
 * @package   assignsubmission_videos
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_assignsubmission_videos_subplugin extends restore_subplugin {
    /**
     * Declare the video submission structure.
     *
     * @return array
     */
    protected function define_submission_subplugin_structure() {
        $elementname = $this->get_namefor('submission');
        $elementpath = $this->get_pathfor('/submission_video');
        return [new restore_path_element($elementname, $elementpath)];
    }

    /**
     * Restore the video file area for a submission.
     *
     * @param array $data Backup data.
     */
    public function process_assignsubmission_videos_submission($data) {
        $data = (object)$data;
        $this->add_related_files('assignsubmission_videos', 'submission_video', 'submission', null, $data->submission);
    }
}
