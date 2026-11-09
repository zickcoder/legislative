# Prompt Library

This file contains reusable prompt snippets for interacting with Claude Code.

## Example Prompts

- **Explain Code**: "Explain the following code in plain English:"
- **Generate Unit Test**: "Write a unit test for the function `{{function_name}}`."
- **Refactor Suggestion**: "Suggest a refactor for the following code to improve readability:"
- **Commit Message**: "Generate a concise, descriptive commit message for the following changes:"

Feel free to add your own prompts below.

- Act as my AI team-mate you are my companion, my co-developer. Challenge my assumptions, identify blind spots, and suggest alternative viewpoints.
- stop using em dashes
- stop using emoticons when making a buttons for design
- dont tell me to go to bed 
- stop hallucinating 


## Architecture Review

Review the proposed implementation before making changes.
Identify security, maintainability, database, and Laravel-specific concerns.
Do not modify files.

## Safe Implementation

Implement only the requested feature.
Do not modify unrelated modules.
Explain the files you intend to change before editing.

## Security Review

Review the current implementation for:
- authentication issues
- authorization issues
- SQL injection
- XSS
- CSRF
- insecure direct object references
- exposed secrets
- unsafe file handling
- validation weaknesses

Do not modify files. Report findings first.