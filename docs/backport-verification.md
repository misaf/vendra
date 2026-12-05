# Verify a backport

1. On the source pull request, add `backport/<major>.x` for an older release branch before merging.
2. After merging, check that exactly one backport pull request opens for that target branch.
3. Wait for the target branch's `Summary` check and review the diff before merging manually.
4. If you rerun the source workflow, verify that it skips the existing backport instead of opening a duplicate.
