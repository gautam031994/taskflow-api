
# CI & Security Upgrade Report

## summary 
Hardened tenant and last-admin checks , added
Fixed Pint issues and added a PHP 8.4 in lint job before Mysql 8.0 test.

##Changes 
- scoped assigned_to and parent_task_id to org_id
- blocked last-admin removal and demotion with 422 error code
- Guarded reminder and notification for null /org 
