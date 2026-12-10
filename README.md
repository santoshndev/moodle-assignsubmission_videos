# Moodle Video Submission Plugin

The Video Submission plugin for Moodle lets students upload video files as part of an Assignment submission. Instructors can play submitted videos directly in Moodle without downloading them first or opening an external application.

The plugin is intended for submissions such as presentations, demonstrations, oral responses, practical assessments, and short recorded explanations.

## Features

- Adds a **Video submissions** option to Moodle assignments.
- Provides a Moodle file manager for uploading one or more videos.
- Restricts submissions to video file types.
- Allows site administrators to set the default number of videos and maximum file size.
- Allows teachers to set limits for each individual assignment.
- Shows uploaded videos in an HTML5 player in the grading view.
- Provides a download link for each submitted video.
- Includes backup and restore support for submitted videos.
- Supports Moodle privacy APIs by exporting and deleting submitted video files.

## Requirements

- Moodle 5.0 or later.
- The Assignment activity must be enabled.
- The Moodle web server and storage must have enough space for the uploaded videos.
- Students' browsers must support the uploaded video format and HTML5 video playback.

The exact upload limit is also affected by:

- Moodle site upload limits.
- Course upload limits.
- Assignment upload limits.
- PHP upload and post limits.
- The web server's upload limits.

When PHP or the web server sets a lower limit than Moodle, the lower limit applies.

## Installation

1. Download the plugin or obtain it as a ZIP archive.
2. In Moodle, open **Site administration**.
3. Go to **Plugins > Install plugins**.
4. Upload the plugin ZIP file.
5. Follow the Moodle on-screen installation prompts.
6. Review the new plugin settings.
7. Visit **Site administration > Notifications** to complete database updates if prompted.

After installation, the plugin appears as a submission type in assignments.

## Configure site-wide defaults

Site administrators can configure defaults under:

**Site administration > Plugins > Activity modules > Assignment > Submission plugins > Video submissions**

The available settings are:

### Enabled by default

Controls whether Video submissions is enabled automatically when a teacher creates a new assignment.

This setting does not enable or disable the plugin for existing assignments.

### Maximum videos per submission

Sets the default maximum number of video files a student can add to one assignment submission.

For example, a value of `3` allows the student to upload up to three videos. The value must be at least `1`.

### Maximum video file size

Sets the default maximum size of individual video files.

The list of available sizes is limited by Moodle and server upload settings.

## Add video submissions to an assignment

1. Turn editing on in the course.
2. Open or create an Assignment.
3. In the assignment settings, find **Submission types**.
4. Enable **Video submissions**.
5. Configure the assignment-specific options:
   - **Maximum number of uploaded videos**
   - **Maximum video file size**
6. Save and display or save the assignment.

The video options are hidden while Video submissions is disabled.

### Maximum number of uploaded videos

Choose how many video files a student may add to the submission. Moodle lets teachers select values from `1` up to the site-wide maximum configured by the administrator.

This limit applies to the file manager rather than to the duration or amount of content in a video.

### Maximum video file size

Choose the maximum size for each uploaded video. A smaller assignment-level limit cannot be higher than the site-wide and Moodle upload limits.

## Submit a video

Students can submit videos from the Assignment submission page:

1. Open the assignment.
2. Select **Add submission**.
3. In the **Upload videos** file manager, select **Add...**.
4. Upload a video from the computer or choose a file from an existing Moodle file repository.
5. Add the permitted number of files.
6. Select **Save changes**.
7. When the assignment allows editing, review the submission and make changes if needed.
8. Select **Submit assignment** to complete the submission process.

Students can remove or replace files while the submission remains editable.

Only video file types are accepted. Moodle rejects files that are not recognized as video files when the submission is saved, even if they are added outside the normal assignment form.

## View submitted videos

### For students

After saving or submitting the assignment, students can:

- Return to the submission page to see their uploaded files.
- Download uploaded videos.
- Edit or replace them if the assignment still allows submission changes.

### For teachers

From the assignment grading page, teachers can:

- Open a student's submission.
- Play each video using the built-in HTML5 video player.
- Use browser playback controls to pause, seek, adjust volume, or enter fullscreen mode.
- Use the download link below a video to save the original file.

If a browser cannot play a file, Moodle displays the download link so the video can be opened in a locally installed media player.

## Video formats and browser support

Moodle recognizes the file as a video based on its type and filename. Playback depends on the student's and teacher's browsers supporting the video container and codec.

MP4 files using broadly supported codecs, such as H264 video and AAC audio, generally provide the best compatibility. WebM is also supported by many modern browsers.

For consistent playback across devices:

- Use a common MP4 format.
- Use the H264 video codec and AAC audio codec when possible.
- Keep the resolution and bitrate appropriate for the course network and device size.
- Test a short sample video before an assignment is released.
- Do not rely on a video codec that is supported only by one operating system or browser.

If an uploaded video does not play in the browser, convert it to MP4/H264/AAC before uploading. This is usually more reliable than increasing server limits.

## Backup and restore

The plugin supports Moodle course and assignment backups. Submitted videos stored in the `submission_video` file area are included with assignment submission backups and restored with the assignment submission data.

Before restoring course content into a live environment, test the restore on a staging or training Moodle site.

## Privacy and data handling

Submitted videos are personal course data and are stored with the Moodle assignment submission.

The plugin:

- Supports Moodle privacy metadata for file storage.
- Exports submitted videos for an assignment privacy export.
- Deletes videos for an assignment context when assignment submissions are deleted.
- Deletes the affected submission files when an individual user's submission data is deleted.

Institutions should include assignment videos in their data retention, backup, and access policies.

## Troubleshooting

### The video submission option is missing

Check that:

- The plugin is installed and enabled.
- The Assignment activity is available.
- The **Video submissions** option is enabled in **Submission types**.
- The assignment is saved after changing submission options.

### The video will not upload

Check Moodle's site, course, assignment, PHP, and web server limits. The final maximum may be lower than the configured assignment limit.

Also confirm that:

- The file is a recognized video format.
- The file size is below the assignment limit.
- The course has enough remaining storage.
- The browser has a stable internet connection.

### The browser cannot play the video

Try an MP4/H264/AAC file and test it in another modern browser. Browsers may support different containers and codecs.

### A file appears in the manager but cannot be saved

The submission validator rejects files that Moodle does not recognize as video files. Remove the file and upload a supported video instead.

### The uploaded video does not appear for the teacher

Confirm that the student saved and submitted the assignment. Ask the student to verify that the file is still listed on the submission page.

If the file was not submitted, the teacher may see no submission or an empty submission depending on the Assignment settings.

## Useful notes for administrators

- Keep the site-wide maximum number of videos reasonable.
- Set the maximum file size based on available storage and expected course network traffic.
- Consider storage growth from video submissions; one student submission can contain several large files.
- Test uploads and playback with the same browsers and devices used by staff and students.
- Convert videos to compatible formats before upload when users commonly submit unsupported recordings.
- Include the plugin in Moodle backup and privacy review procedures.

## License

This plugin is distributed under the GNU General Public License, version 3 or later.
