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
 * Video submission plugin implementation.
 *
 * @package    assignsubmission_videos
 * @copyright  2026 Santosh Nagargoje <santosh.nag2217@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use core_external\external_value;

/**
 * Submission plugin for student video uploads.
 *
 * @package   assignsubmission_videos
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class assign_submission_videos extends assign_submission_plugin {
    /**
     * Return the plugin name.
     *
     * @return string
     */
    public function get_name() {
        return get_string('pluginname', 'assignsubmission_videos');
    }

    /**
     * Add assignment-level upload limits.
     *
     * @param MoodleQuickForm $mform The assignment settings form.
     */
    public function get_settings(MoodleQuickForm $mform) {
        global $CFG, $COURSE;

        $maxfiles = get_config('assignsubmission_videos', 'maxfiles');
        $maxfiles = max(1, (int)$maxfiles);

        $options = [];
        for ($count = 1; $count <= $maxfiles; $count++) {
            $options[$count] = $count;
        }

        $mform->addElement(
            'select',
            'assignsubmission_videos_maxfiles',
            get_string('maxfilessubmission', 'assignsubmission_videos'),
            $options
        );
        $mform->addHelpButton('assignsubmission_videos_maxfiles', 'maxfilessubmission', 'assignsubmission_videos');
        $mform->setDefault('assignsubmission_videos_maxfiles', $maxfiles);
        $mform->hideIf('assignsubmission_videos_maxfiles', 'assignsubmission_videos_enabled', 'notchecked');

        $sitebytes = get_config('assignsubmission_videos', 'maxbytes');
        $sitebytes = $sitebytes ? $sitebytes : $CFG->maxbytes;
        $choices = get_max_upload_sizes($CFG->maxbytes, $COURSE->maxbytes, $sitebytes);
        $maxbytes = $this->assignment->has_instance() ? $this->get_config('maxsubmissionsizebytes') : null;
        if (!$maxbytes) {
            $maxbytes = $sitebytes;
        }

        $mform->addElement(
            'select',
            'assignsubmission_videos_maxsizebytes',
            get_string('maximumsubmissionsize', 'assignsubmission_videos'),
            $choices
        );
        $mform->addHelpButton('assignsubmission_videos_maxsizebytes', 'maximumsubmissionsize', 'assignsubmission_videos');
        $mform->setDefault('assignsubmission_videos_maxsizebytes', $maxbytes);
        $mform->hideIf('assignsubmission_videos_maxsizebytes', 'assignsubmission_videos_enabled', 'notchecked');
    }

    /**
     * Save assignment-level upload limits.
     *
     * @param stdClass $data Form data.
     * @return bool
     */
    public function save_settings(stdClass $data) {
        if (isset($data->assignsubmission_videos_maxfiles)) {
            $this->set_config('maxfilesubmissions', $data->assignsubmission_videos_maxfiles);
        }
        if (isset($data->assignsubmission_videos_maxsizebytes)) {
            $this->set_config('maxsubmissionsizebytes', $data->assignsubmission_videos_maxsizebytes);
        }
        return true;
    }

    /**
     * Get the file manager options for the configured limits.
     *
     * @return array
     */
    private function get_file_options(): array {
        global $CFG;

        $maxbytes = $this->get_config('maxsubmissionsizebytes');
        if (!$maxbytes) {
            $maxbytes = get_config('assignsubmission_videos', 'maxbytes');
        }
        if (!$maxbytes) {
            $maxbytes = get_max_upload_file_size($CFG->maxbytes, $this->assignment->get_course()->maxbytes);
        }

        return [
            'subdirs' => 0,
            'maxbytes' => $maxbytes,
            'maxfiles' => max(1, (int)$this->get_config('maxfilesubmissions')),
            'accepted_types' => ['video'],
            'return_types' => (FILE_INTERNAL | FILE_CONTROLLED_LINK),
        ];
    }

    /**
     * Add the video file manager to the student submission form.
     *
     * @param stdClass|null $submission The submission being edited.
     * @param MoodleQuickForm $mform The submission form.
     * @param stdClass $data Form data.
     * @return bool
     */
    public function get_form_elements($submission, MoodleQuickForm $mform, stdClass $data) {
        $fileoptions = $this->get_file_options();
        $submissionid = $submission ? $submission->id : 0;

        file_prepare_standard_filemanager(
            $data,
            'video',
            $fileoptions,
            $this->assignment->get_context(),
            'assignsubmission_videos',
            'submission_video',
            $submissionid
        );
        $mform->addElement('filemanager', 'video_filemanager', $this->get_name(), null, $fileoptions);
        $mform->addHelpButton('video_filemanager', 'video_submission', 'assignsubmission_videos');
        return true;
    }

    /**
     * Save uploaded videos into the submission file area.
     *
     * @param stdClass $submission The submission record.
     * @param stdClass $data Form data.
     * @return bool
     */
    public function save(stdClass $submission, stdClass $data) {
        $this->validate_video_files($data->video_filemanager ?? 0);
        $data = file_postupdate_standard_filemanager(
            $data,
            'video',
            $this->get_file_options(),
            $this->assignment->get_context(),
            'assignsubmission_videos',
            'submission_video',
            $submission->id
        );
        return true;
    }

    /**
     * Remove the videos associated with a submission.
     *
     * @param stdClass $submission The submission record.
     * @return bool
     */
    public function remove(stdClass $submission) {
        get_file_storage()->delete_area_files(
            $this->assignment->get_context()->id,
            'assignsubmission_videos',
            'submission_video',
            $submission->id
        );
        return true;
    }

    /**
     * Return submitted video files for export.
     *
     * @param stdClass $submission The submission record.
     * @param stdClass $user User record, unused.
     * @return array
     */
    public function get_files(stdClass $submission, stdClass $user) {
        $result = [];
        $files = get_file_storage()->get_area_files(
            $this->assignment->get_context()->id,
            'assignsubmission_videos',
            'submission_video',
            $submission->id,
            'timemodified, id',
            false
        );
        foreach ($files as $file) {
            if (isset($submission->exportfullpath) && $submission->exportfullpath === false) {
                $result[$file->get_filename()] = $file;
            } else {
                $result[$file->get_filepath() . $file->get_filename()] = $file;
            }
        }
        return $result;
    }

    /**
     * Display a compact list of submitted videos.
     *
     * @param stdClass $submission The submission record.
     * @param bool $showviewlink Whether to show a link to the full view.
     * @return string
     */
    public function view_summary(stdClass $submission, &$showviewlink) {
        $count = $this->count_files($submission->id);
        $showviewlink = $count > 0;
        if (!$count) {
            return '';
        }
        return get_string('countvideos', 'assignsubmission_videos', $count);
    }

    /**
     * Render submitted videos with HTML5 players for the grading view.
     *
     * @param stdClass $submission The submission record.
     * @return string
     */
    public function view(stdClass $submission) {
        $output = '';
        $files = get_file_storage()->get_area_files(
            $this->assignment->get_context()->id,
            'assignsubmission_videos',
            'submission_video',
            $submission->id,
            'id',
            false
        );
        foreach ($files as $file) {
            $url = moodle_url::make_pluginfile_url(
                $this->assignment->get_context()->id,
                'assignsubmission_videos',
                'submission_video',
                $submission->id,
                $file->get_filepath(),
                $file->get_filename()
            );
            $source = html_writer::empty_tag('source', [
                'src' => $url->out(false),
                'type' => $file->get_mimetype(),
            ]);
            $player = html_writer::tag('video', $source . get_string('videonotsupported', 'assignsubmission_videos'), [
                'controls' => 'controls',
                'preload' => 'none',
                'playsinline' => 'playsinline',
                'class' => 'assignsubmission-video-player',
                'aria-label' => $file->get_filename(),
            ]);
            $downloadurl = moodle_url::make_pluginfile_url(
                $this->assignment->get_context()->id,
                'assignsubmission_videos',
                'submission_video',
                $submission->id,
                $file->get_filepath(),
                $file->get_filename(),
                true
            );
            $output .= html_writer::div($player . html_writer::div(
                html_writer::link($downloadurl, get_string('downloadvideo', 'assignsubmission_videos')),
                'assignsubmission-video-download'
            ), 'assignsubmission-video-item');
        }
        return $output;
    }

    /**
     * Return whether this submission has no video files.
     *
     * @param stdClass $submission The submission record.
     * @return bool
     */
    public function is_empty(stdClass $submission) {
        return $this->count_files($submission->id) === 0;
    }

    /**
     * Determine whether a pending submission contains an uploaded video.
     *
     * @param stdClass $data Submission form data.
     * @return bool
     */
    public function submission_is_empty(stdClass $data) {
        global $USER;

        if (empty($data->video_filemanager)) {
            return true;
        }
        $files = get_file_storage()->get_area_files(
            context_user::instance($USER->id)->id,
            'user',
            'draft',
            $data->video_filemanager,
            'id',
            false
        );
        return empty($files);
    }

    /**
     * Copy videos when a student starts a new attempt based on the previous attempt.
     *
     * @param stdClass $sourcesubmission The previous submission.
     * @param stdClass $destsubmission The new submission.
     * @return bool
     */
    public function copy_submission(stdClass $sourcesubmission, stdClass $destsubmission) {
        $contextid = $this->assignment->get_context()->id;
        $files = get_file_storage()->get_area_files(
            $contextid,
            'assignsubmission_videos',
            'submission_video',
            $sourcesubmission->id,
            'id',
            false
        );
        foreach ($files as $file) {
            get_file_storage()->create_file_from_storedfile(['itemid' => $destsubmission->id], $file);
        }
        return true;
    }

    /**
     * List the file areas used by this plugin.
     *
     * @return array
     */
    public function get_file_areas() {
        return ['submission_video' => $this->get_name()];
    }

    /**
     * Return the web service parameters for a video submission.
     *
     * @return array
     */
    public function get_external_parameters() {
        return [
            'video_filemanager' => new external_value(
                PARAM_INT,
                'The id of a draft area containing videos for this submission.',
                VALUE_OPTIONAL
            ),
        ];
    }

    /**
     * Return plugin configuration for web services.
     *
     * @return array
     */
    public function get_config_for_external() {
        return (array)$this->get_config();
    }

    /**
     * Count files in a submission's video area.
     *
     * @param int $submissionid Submission ID.
     * @return int
     */
    private function count_files(int $submissionid): int {
        return count(get_file_storage()->get_area_files(
            $this->assignment->get_context()->id,
            'assignsubmission_videos',
            'submission_video',
            $submissionid,
            'id',
            false
        ));
    }

    /**
     * Reject non-video files even when submissions are saved outside the web form.
     *
     * @param int $draftitemid Draft area ID.
     */
    private function validate_video_files(int $draftitemid): void {
        global $USER;

        if (!$draftitemid) {
            return;
        }

        $filetypes = new \core_form\filetypes_util();
        $files = get_file_storage()->get_area_files(
            context_user::instance($USER->id)->id,
            'user',
            'draft',
            $draftitemid,
            'id',
            false
        );
        foreach ($files as $file) {
            if (!$filetypes->is_allowed_file_type($file->get_filename(), ['video'])) {
                throw new moodle_exception('invalidfiletype', 'error', '', $file->get_filename());
            }
        }
    }
}
