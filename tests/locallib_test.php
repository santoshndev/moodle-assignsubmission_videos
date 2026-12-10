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

namespace assignsubmission_videos;

use mod_assign_test_generator;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/assign/tests/generator.php');

/**
 * Tests for the video assignment submission plugin.
 *
 * @package    assignsubmission_videos
 * @copyright  2026 Santosh Nagargoje <santosh.nag2217@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class locallib_test extends \advanced_testcase {
    use mod_assign_test_generator;

    /**
     * Verify uploads are saved and exposed as playable videos to graders.
     *
     * @covers \assign_submission_videos
     */
    public function test_video_submission_is_saved_rendered_and_removed(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $assign = $this->create_instance($course, [
            'assignsubmission_videos_enabled' => 1,
            'assignsubmission_videos_maxfiles' => 2,
            'assignsubmission_videos_maxsizebytes' => 1048576,
        ]);
        $this->setUser($student);

        $submission = $assign->get_user_submission($student->id, true);
        $draftitemid = file_get_unused_draft_itemid();
        $filestorage = get_file_storage();
        $filestorage->create_file_from_string((object)[
            'contextid' => \context_user::instance($student->id)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $draftitemid,
            'filepath' => '/',
            'filename' => 'presentation.mp4',
            'mimetype' => 'video/mp4',
        ], 'test video data');
        $filestorage->create_file_from_string((object)[
            'contextid' => \context_user::instance($student->id)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $draftitemid,
            'filepath' => '/',
            'filename' => 'presentation-2.mp4',
            'mimetype' => 'video/mp4',
        ], 'second test video data');

        $plugin = $assign->get_submission_plugin_by_type('videos');
        $this->assertFalse($plugin->submission_is_empty((object)['video_filemanager' => $draftitemid]));
        $plugin->save($submission, (object)['video_filemanager' => $draftitemid]);

        $this->assertFalse($plugin->is_empty($submission));
        $rendered = $plugin->view($submission);
        $this->assertStringContainsString('<video', $rendered);
        $this->assertSame(2, substr_count($rendered, '<video'));
        $this->assertSame(2, substr_count($rendered, 'preload="none"'));
        $this->assertStringContainsString('type="video/mp4"', $rendered);
        $this->assertStringContainsString('presentation.mp4', $rendered);
        $this->assertStringContainsString('presentation-2.mp4', $rendered);
        $this->assertStringContainsString('/pluginfile.php/', $rendered);

        $plugin->remove($submission);
        $this->assertTrue($plugin->is_empty($submission));
    }

    /**
     * Ensure a non-video file cannot be saved through a direct plugin call.
     *
     * @covers \assign_submission_videos::save
     */
    public function test_non_video_submission_file_is_rejected(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $assign = $this->create_instance($course, ['assignsubmission_videos_enabled' => 1]);
        $this->setUser($student);

        $submission = $assign->get_user_submission($student->id, true);
        $draftitemid = file_get_unused_draft_itemid();
        get_file_storage()->create_file_from_string((object)[
            'contextid' => \context_user::instance($student->id)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $draftitemid,
            'filepath' => '/',
            'filename' => 'not-a-video.txt',
        ], 'not a video');

        $plugin = $assign->get_submission_plugin_by_type('videos');
        $this->expectException(\moodle_exception::class);
        $plugin->save($submission, (object)['video_filemanager' => $draftitemid]);
    }

    /**
     * Verify video files can be exported when the request has no explicit user object.
     *
     * @covers \assignsubmission_videos\privacy\provider::export_submission_user_data
     */
    public function test_privacy_export_submission_user_data(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $assign = $this->create_instance($course, ['assignsubmission_videos_enabled' => 1]);
        $submission = $assign->get_user_submission($student->id, true);

        get_file_storage()->create_file_from_string((object)[
            'contextid' => $assign->get_context()->id,
            'component' => 'assignsubmission_videos',
            'filearea' => 'submission_video',
            'itemid' => $submission->id,
            'filepath' => '/',
            'filename' => 'submission.mp4',
            'mimetype' => 'video/mp4',
        ], 'test video data');

        $writer = \core_privacy\local\request\writer::with_context($assign->get_context());
        $requestdata = new \mod_assign\privacy\assign_plugin_request_data(
            $assign->get_context(),
            $assign,
            $submission,
            ['Attempt 1']
        );
        \assignsubmission_videos\privacy\provider::export_submission_user_data($requestdata);

        $exportedfiles = $writer->get_files(['Attempt 1']);
        $this->assertArrayHasKey('submission.mp4', $exportedfiles);
        $this->assertInstanceOf(\stored_file::class, $exportedfiles['submission.mp4']);
        $this->assertSame('submission.mp4', $exportedfiles['submission.mp4']->get_filename());

        \core_privacy\local\request\writer::reset();
        $teacher = $this->getDataGenerator()->create_user();
        $teacherrequest = new \mod_assign\privacy\assign_plugin_request_data(
            $assign->get_context(),
            $assign,
            $submission,
            ['Attempt 1'],
            $teacher
        );
        $writer = \core_privacy\local\request\writer::with_context($assign->get_context());
        \assignsubmission_videos\privacy\provider::export_submission_user_data($teacherrequest);
        $this->assertFalse($writer->has_any_data());
    }
}
